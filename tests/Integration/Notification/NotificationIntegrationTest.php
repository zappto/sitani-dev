<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms09NotificationSeller(): array
{
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Notifikasi',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ]);

    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Notifikasi',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 10,
        'status' => ProductStatus::Active,
    ]);

    return [$seller, $profile, $product];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function ms09OrderPayload(Product $product, array $overrides = []): array
{
    return array_merge([
        'product_id' => $product->id,
        'quantity' => '2',
        'notes' => null,
        'idempotency_key' => (string) Str::uuid7(),
    ], $overrides);
}

test('creating an order notifies the seller once and idempotent retries do not duplicate', function () {
    [$seller, , $product] = ms09NotificationSeller();
    $buyer = User::factory()->create();
    $key = (string) Str::uuid7();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms09OrderPayload($product, ['idempotency_key' => $key]))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();
    $notification = $seller->notifications()->sole();

    expect($notification)->toBeInstanceOf(DatabaseNotification::class)
        ->and($notification->type)->toBe(NewOrderNotification::class)
        ->and($notification->data)->toBe([
            'kind' => 'new_order',
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'product_name' => 'Bayam Notifikasi',
            'total_amount' => 10000,
            'url' => '/seller/orders/'.$order->id,
        ])
        ->and($buyer->notifications()->count())->toBe(0)
        ->and($seller->unreadNotifications()->count())->toBe(1);

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms09OrderPayload($product, ['idempotency_key' => $key]))
        ->assertSessionHasNoErrors();

    expect(Order::query()->count())->toBe(1)
        ->and($product->refresh()->stock)->toBe(8)
        ->and($seller->notifications()->count())->toBe(1);
});

test('seller status changes notify the buyer and buyer cancellation notifies the seller', function () {
    [$seller, , $product] = ms09NotificationSeller();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms09OrderPayload($product))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-status', $order), ['status' => 'accepted'])
        ->assertSessionHasNoErrors();

    $acceptedNotification = $buyer->notifications()->sole();

    expect($acceptedNotification->type)->toBe(OrderStatusChangedNotification::class)
        ->and($acceptedNotification->data)->toBe([
            'kind' => 'order_status_changed',
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'status' => 'accepted',
            'status_label' => 'Diterima',
            'url' => '/orders/'.$order->id,
        ])
        ->and($seller->notifications()->count())->toBe(1);

    $this->actingAs($buyer)
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasNoErrors();

    $sellerNotification = $seller->notifications()
        ->where('type', OrderStatusChangedNotification::class)
        ->sole();

    expect($sellerNotification->data)->toBe([
        'kind' => 'order_status_changed',
        'order_id' => $order->id,
        'order_number' => $order->order_number,
        'status' => 'cancelled',
        'status_label' => 'Dibatalkan',
        'url' => '/seller/orders/'.$order->id,
    ])
        ->and($buyer->notifications()->count())->toBe(1)
        ->and($product->refresh()->stock)->toBe(10);
});

test('invalid status transitions do not create notifications', function () {
    [$seller, , $product] = ms09NotificationSeller();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms09OrderPayload($product))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();
    $sellerNotificationCount = $seller->notifications()->count();

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-status', $order), ['status' => 'completed'])
        ->assertSessionHasErrors('status');

    $this->actingAs($buyer)
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasNoErrors();

    $this->actingAs($buyer)
        ->from(route('orders.show', $order))
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasErrors('status');

    expect($seller->notifications()->count())->toBe($sellerNotificationCount + 1)
        ->and($buyer->notifications()->count())->toBe(0)
        ->and($order->refresh()->status)->toBe(OrderStatus::Cancelled);
});

test('notification page lists only own notifications with pagination and safe fields', function () {
    [$seller, , $product] = ms09NotificationSeller();
    $buyer = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms09OrderPayload($product))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    $this->actingAs($other)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index', false)
            ->where('unread_count', 0)
            ->has('notifications.data', 0)
            ->where('unreadNotificationsCount', 0),
        );

    $this->actingAs($seller)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index', false)
            ->where('unread_count', 1)
            ->where('unreadNotificationsCount', 1)
            ->where('notifications.data.0.id', $seller->notifications()->sole()->id)
            ->where('notifications.data.0.kind', 'new_order')
            ->where('notifications.data.0.title', 'Pesanan Baru')
            ->where('notifications.data.0.message', 'Pesanan '.$order->order_number.' untuk Bayam Notifikasi menunggu konfirmasi Anda.')
            ->where('notifications.data.0.url', '/seller/orders/'.$order->id)
            ->where('notifications.data.0.read_at', null)
            ->missing('notifications.data.0.data')
            ->missing('notifications.data.0.type'),
        );

    for ($index = 0; $index < 15; $index++) {
        $seller->notify(new NewOrderNotification(
            (string) Str::uuid7(),
            'STN-EXTRA-'.$index,
            'Produk '.$index,
            1000,
        ));
    }

    $this->actingAs($seller)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notifications.data', 15)
            ->where('notifications.meta.total', 16)
            ->where('notifications.meta.last_page', 2),
        );
});

test('notifications can be marked read and marked all read only by their owner', function () {
    [$seller, , $product] = ms09NotificationSeller();
    $buyer = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms09OrderPayload($product))
        ->assertSessionHasNoErrors();

    $notification = $seller->notifications()->sole();

    $this->actingAs($other)
        ->patch(route('notifications.read', $notification->id))
        ->assertNotFound();

    $this->actingAs($seller)
        ->patch(route('notifications.read', 'not-a-uuid'))
        ->assertNotFound();

    $this->actingAs($seller)
        ->from(route('notifications.index'))
        ->patch(route('notifications.read', $notification->id))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHasNoErrors();

    expect($notification->refresh()->read_at)->not->toBeNull();

    $this->actingAs($seller)
        ->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unread_count', 0)
            ->where('unreadNotificationsCount', 0)
            ->where('notifications.data.0.read_at', fn (mixed $value): bool => is_string($value)),
        );

    $seller->notify(new NewOrderNotification((string) Str::uuid7(), 'STN-A', 'A', 1000));
    $seller->notify(new NewOrderNotification((string) Str::uuid7(), 'STN-B', 'B', 1000));

    $this->actingAs($other)
        ->post(route('notifications.read-all'))
        ->assertSessionHasNoErrors();

    expect($seller->unreadNotifications()->count())->toBe(2);

    $this->actingAs($seller)
        ->from(route('notifications.index'))
        ->post(route('notifications.read-all'))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHasNoErrors();

    expect($seller->unreadNotifications()->count())->toBe(0)
        ->and($seller->notifications()->count())->toBe(3);
});

test('notification endpoints reject unknown fields and invalid queries', function () {
    [$seller, , $product] = ms09NotificationSeller();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms09OrderPayload($product))
        ->assertSessionHasNoErrors();

    $notification = $seller->notifications()->sole();

    $this->actingAs($seller)
        ->patchJson(route('notifications.read', $notification->id), ['read_at' => now()->toISOString()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('read_at');

    $this->actingAs($seller)
        ->postJson(route('notifications.read-all'), ['extra' => 'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('extra');

    $this->actingAs($seller)
        ->getJson(route('notifications.index', ['page' => '0']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('page');

    $this->actingAs($seller)
        ->getJson(route('notifications.index', ['extra' => 'x']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('extra');

    expect($notification->refresh()->read_at)->toBeNull();
});

test('notification routes require authentication and writes are rate limited', function () {
    $user = User::factory()->create();

    $this->get(route('notifications.index'))->assertRedirect(route('login'));
    $this->post(route('notifications.read-all'))->assertRedirect(route('login'));

    RateLimiter::increment(md5('global'.$user->id.'|127.0.0.1'), amount: 60);

    $this->actingAs($user)
        ->post(route('notifications.read-all'))
        ->assertTooManyRequests();
});
