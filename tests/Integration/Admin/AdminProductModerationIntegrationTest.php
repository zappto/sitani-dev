<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms08ProductAdmin(): User
{
    return User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
}

/**
 * @return array{0: User, 1: SellerProfile, 2: Product}
 */
function ms08ProductSeller(): array
{
    $seller = User::factory()->create(['name' => 'Nama Akun Seller']);
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Moderasi',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ]);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Moderasi',
        'price' => 7000,
        'unit' => 'kg',
        'stock' => 7,
        'location' => 'Semarang',
    ]);

    return [$seller, $profile, $product];
}

test('guests and non admins cannot access product moderation routes', function () {
    [$seller, , $product] = ms08ProductSeller();
    $buyer = User::factory()->create();

    $this->get(route('admin.products.index'))->assertRedirect(route('login'));
    $this->patch(route('admin.products.takedown', $product))->assertRedirect(route('login'));

    foreach ([$buyer, $seller] as $user) {
        $this->actingAs($user)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.products.takedown', $product))->assertForbidden();
    }

    expect($product->refresh()->status)->toBe(ProductStatus::Active)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('admin product list is paginated with seller and category information', function () {
    $admin = ms08ProductAdmin();
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani List',
        'contact' => '081234567890',
        'location' => 'Demak',
        'status' => SellerStatus::Active,
    ]);
    Product::factory()->count(15)->create(['seller_id' => $seller->id]);
    Product::factory()->inactive()->create([
        'seller_id' => $seller->id,
        'name' => 'Produk Nonaktif',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index', false)
            ->has('products.data', 15)
            ->where('products.meta.total', 16)
            ->has('products.data.0', fn (Assert $product) => $product
                ->has('id')
                ->where('name', 'Produk Nonaktif')
                ->has('price')
                ->has('unit')
                ->has('stock')
                ->has('image_url')
                ->where('status', 'inactive')
                ->where('status_label', 'Nonaktif')
                ->has('location')
                ->has('created_at')
                ->has('category', fn (Assert $category) => $category->has('id')->has('name'))
                ->where('seller.user_id', $seller->id)
                ->where('seller.seller_name', 'Tani List')
                ->where('seller.contact', '081234567890')
                ->where('seller.location', 'Demak')
                ->where('seller.status', 'active')
                ->where('seller.status_label', 'Aktif'),
            ),
        );

    $this->actingAs($admin)
        ->get(route('admin.products.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.status', 'active')
            ->where('products.data.0.status_label', 'Aktif'),
        );

    $this->actingAs($admin)
        ->get(route('admin.products.index', ['seller_id' => $seller->id]))
        ->assertSessionHasErrors();
});

test('admin takedown hides product from public catalog while preserving order snapshot and stock', function () {
    $admin = ms08ProductAdmin();
    [$seller, , $product] = ms08ProductSeller();
    $buyer = User::factory()->create();

    $order = Order::factory()->create([
        'buyer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'total_amount' => 35000,
        'status' => OrderStatus::Pending,
    ]);
    $item = OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'quantity' => 5,
        'unit' => 'kg',
        'price' => 7000,
        'subtotal' => 35000,
    ]);

    $this->get(route('products.show', $product))->assertOk();

    $this->actingAs($admin)
        ->patch(route('admin.products.takedown', $product))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products.index'));

    expect($product->refresh()->status)->toBe(ProductStatus::Inactive)
        ->and($product->stock)->toBe(7)
        ->and(AuditLog::query()->count())->toBe(1);

    $audit = AuditLog::query()->sole();

    expect($audit->actor_id)->toBe($admin->id)
        ->and($audit->action)->toBe(AuditAction::ProductTakenDown)
        ->and($audit->subject_type)->toBe(AuditSubject::Product)
        ->and($audit->subject_id)->toBe($product->id)
        ->and($audit->metadata)->toBe([
            'previous_status' => 'active',
            'new_status' => 'inactive',
            'product_name' => 'Bayam Moderasi',
        ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
    $this->get(route('products.show', $product))->assertNotFound();

    $item->refresh();
    $order->refresh();

    expect($item->product_id)->toBe($product->id)
        ->and($item->product_name)->toBe('Bayam Moderasi')
        ->and($item->price)->toBe(7000)
        ->and($item->subtotal)->toBe(35000)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->total_amount)->toBe(35000);

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.id', $order->id)
            ->where('order.items.0.product_name', 'Bayam Moderasi')
            ->where('order.items.0.subtotal', 35000)
            ->where('order.status', 'pending'),
        );
});

test('takedown on an inactive product is a no-op without a new audit record', function () {
    $admin = ms08ProductAdmin();
    [, , $product] = ms08ProductSeller();
    $product->status = ProductStatus::Inactive;
    $product->save();
    AuditLog::query()->delete();

    $this->actingAs($admin)
        ->patch(route('admin.products.takedown', $product))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products.index'));

    expect($product->refresh()->status)->toBe(ProductStatus::Inactive)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('takedown rejects unknown fields without side effects', function () {
    $admin = ms08ProductAdmin();
    [, , $product] = ms08ProductSeller();

    $this->actingAs($admin)
        ->from(route('admin.products.index'))
        ->patch(route('admin.products.takedown', $product), ['status' => 'active'])
        ->assertSessionHasErrors('status')
        ->assertRedirect(route('admin.products.index'));

    expect($product->refresh()->status)->toBe(ProductStatus::Active)
        ->and(AuditLog::query()->count())->toBe(0);
});
