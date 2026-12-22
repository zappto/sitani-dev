<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms11Admin(): User
{
    return User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
}

/**
 * @return array{0: User, 1: User, 2: Product, 3: Order, 4: Review}
 */
function ms11AdminReviewFixture(array $overrides = []): array
{
    $admin = ms11Admin();
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Moderasi MS11',
    ]);
    $buyer = User::factory()->create([
        'name' => 'Pembeli Moderasi',
        'email' => 'pembeli-moderasi@example.com',
    ]);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Produk Moderasi MS11',
    ]);
    $order = Order::factory()->create([
        'buyer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'total_amount' => $product->price,
        'status' => OrderStatus::Completed,
        'idempotency_key' => (string) Str::uuid7(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'quantity' => 1,
        'unit' => $product->unit,
        'price' => $product->price,
        'subtotal' => $product->price,
    ]);
    $review = Review::factory()->create(array_merge([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'rating' => 2,
        'body' => 'Ulasan perlu ditinjau',
        'status' => ReviewStatus::Visible,
    ], $overrides));

    return [$admin, $buyer, $product, $order, $review];
}

test('guests and non admins cannot access admin review routes', function () {
    [$admin, $buyer, , , $review] = ms11AdminReviewFixture();
    $seller = User::factory()->create();

    $this->get(route('admin.reviews.index'))->assertRedirect(route('login'));
    $this->patch(route('admin.reviews.takedown', $review))->assertRedirect(route('login'));

    foreach ([$buyer, $seller] as $user) {
        $this->actingAs($user)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($user)
            ->patch(route('admin.reviews.takedown', $review))
            ->assertForbidden();
    }

    expect($review->refresh()->status)->toBe(ReviewStatus::Visible)
        ->and(AuditLog::query()->count())->toBe(0);

    $this->actingAs($admin)
        ->get(route('admin.reviews.index'))
        ->assertOk();
});

test('admin review list is paginated and exposes moderation context only', function () {
    [$admin, $buyer, $product, $order] = ms11AdminReviewFixture();
    $sellerProfile = SellerProfile::query()->where('user_id', $product->seller_id)->sole();

    for ($index = 0; $index < 15; $index++) {
        $extraOrder = Order::factory()->create([
            'buyer_id' => $buyer->id,
            'seller_id' => $product->seller_id,
            'total_amount' => $product->price,
            'status' => OrderStatus::Completed,
            'idempotency_key' => (string) Str::uuid7(),
        ]);
        Review::factory()->create([
            'order_id' => $extraOrder->id,
            'product_id' => $product->id,
            'rating' => 5,
            'body' => 'Ulasan tambahan '.$index,
            'status' => ReviewStatus::Visible,
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.reviews.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reviews/index', false)
            ->has('reviews.data', 15)
            ->where('reviews.meta.total', 16)
            ->has('reviews.data.0', fn (Assert $review) => $review
                ->has('id')
                ->has('rating')
                ->has('body')
                ->where('status', 'visible')
                ->where('status_label', 'Tampil')
                ->has('created_at')
                ->where('buyer.name', 'Pembeli Moderasi')
                ->where('product.id', $product->id)
                ->where('product.name', 'Produk Moderasi MS11')
                ->where('seller.id', $sellerProfile->user_id)
                ->where('seller.seller_name', 'Tani Moderasi MS11')
                ->missing('buyer.email')
                ->missing('buyer.phone')
                ->missing('order_id'),
            ),
        );

    $this->actingAs($admin)
        ->get(route('admin.reviews.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('reviews.data', 1));

    $this->actingAs($admin)
        ->get(route('admin.reviews.index', ['status' => 'hidden']))
        ->assertSessionHasErrors();
});

test('admin can takedown a visible review with audit and idempotent repeat', function () {
    [$admin, , $product, , $review] = ms11AdminReviewFixture();

    expect($product->refresh()->ratingCount())->toBe(0);

    $this->actingAs($admin)
        ->patch(route('admin.reviews.takedown', $review), [])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.reviews.index'));

    $review->refresh();

    expect($review->status)->toBe(ReviewStatus::Hidden)
        ->and(AuditLog::query()->count())->toBe(1);

    $audit = AuditLog::query()->sole();

    expect($audit->actor_id)->toBe($admin->id)
        ->and($audit->action)->toBe(AuditAction::ReviewTakenDown)
        ->and($audit->subject_type)->toBe(AuditSubject::Review)
        ->and($audit->subject_id)->toBe($review->id)
        ->and($audit->metadata)->toBe([
            'previous_status' => 'visible',
            'new_status' => 'hidden',
        ]);

    $this->actingAs($admin)
        ->patch(route('admin.reviews.takedown', $review), [])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.reviews.index'));

    expect($review->refresh()->status)->toBe(ReviewStatus::Hidden)
        ->and(AuditLog::query()->count())->toBe(1);
});

test('takedown removes review from public aggregates and listing but keeps it for admin', function () {
    [$admin, , $product, , $review] = ms11AdminReviewFixture([
        'rating' => 5,
        'body' => 'Ulasan publik yang akan diturunkan',
    ]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.rating_average', 5)
            ->where('product.rating_count', 1)
            ->where('product.seller.rating_average', 5)
            ->where('product.seller.rating_count', 1)
            ->has('product.reviews', 1),
        );

    $this->actingAs($admin)
        ->patch(route('admin.reviews.takedown', $review), [])
        ->assertSessionHasNoErrors();

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.rating_average', null)
            ->where('product.rating_count', 0)
            ->where('product.seller.rating_average', null)
            ->where('product.seller.rating_count', 0)
            ->has('product.reviews', 0),
        );

    $html = $this->get(route('products.show', $product))->getContent();

    expect($html)->not->toContain('Ulasan publik yang akan diturunkan');

    $this->actingAs($admin)
        ->get(route('admin.reviews.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('reviews.data', 1)
            ->where('reviews.data.0.id', $review->id)
            ->where('reviews.data.0.status', 'hidden')
            ->where('reviews.data.0.status_label', 'Disembunyikan')
            ->where('reviews.data.0.body', 'Ulasan publik yang akan diturunkan'),
        );
});

test('takedown rejects unknown body fields without changing review', function () {
    [$admin, , , , $review] = ms11AdminReviewFixture();

    $this->actingAs($admin)
        ->from(route('admin.reviews.index'))
        ->patch(route('admin.reviews.takedown', $review), [
            'status' => 'visible',
        ])
        ->assertSessionHasErrors('status')
        ->assertRedirect(route('admin.reviews.index'));

    expect($review->refresh()->status)->toBe(ReviewStatus::Visible)
        ->and(AuditLog::query()->count())->toBe(0);
});
