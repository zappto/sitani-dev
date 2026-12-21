<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms08RegAdmin(): User
{
    return User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
}

/**
 * @return array{0: User, 1: SellerProfile, 2: Product}
 */
function ms08RegSellerProduct(): array
{
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Regresi Admin',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ]);
    $category = Category::factory()->create(['name' => 'Sayuran Regresi Admin']);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'name' => 'Bayam Regresi Admin',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 5,
        'location' => 'Semarang',
    ]);

    return [$seller, $profile, $product];
}

test('public catalog and product detail keep existing fields and whatsapp link', function () {
    [$seller, $profile, $product] = ms08RegSellerProduct();
    $buyer = User::factory()->create();

    $this->get(route('products.index', ['q' => 'Bayam Regresi Admin']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.seller_name', 'Tani Regresi Admin')
            ->where('products.data.0.is_orderable', true),
        );

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->where('product.id', $product->id)
            ->where('product.category.name', 'Sayuran Regresi Admin')
            ->where('product.is_orderable', true)
            ->where('product.can_report', false)
            ->where('product.seller.seller_name', 'Tani Regresi Admin')
            ->where('product.seller.contact', '081234567890')
            ->where('product.seller.whatsapp_url', 'https://wa.me/6281234567890?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20Bayam%20Regresi%20Admin%20di%20SITANI.')
            ->missing('product.seller.user_id'),
        );

    $this->actingAs($buyer)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.can_report', true)
            ->where('product.seller.seller_name', 'Tani Regresi Admin'),
        );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show')
            ->where('seller.id', $profile->id)
            ->where('seller.status', 'active')
            ->has('products.data', 1),
        );

    expect($seller->isSeller())->toBeTrue();
});

test('admin takedown keeps order snapshots and seller order processing intact', function () {
    $admin = ms08RegAdmin();
    [$seller, , $product] = ms08RegSellerProduct();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'notes' => 'Ambil sore',
            'idempotency_key' => (string) Str::uuid7(),
        ])
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($product->refresh()->stock)->toBe(3);

    $this->actingAs($admin)
        ->patch(route('admin.products.takedown', $product))
        ->assertRedirect(route('admin.products.index'));

    $this->get(route('products.show', $product))->assertNotFound();

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/show')
            ->where('order.id', $order->id)
            ->where('order.items.0.product_name', 'Bayam Regresi Admin')
            ->where('order.items.0.quantity', 2)
            ->where('order.items.0.subtotal', 10000)
            ->where('order.status', 'pending'),
        );

    $this->actingAs($seller)
        ->get(route('seller.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.id', $order->id)
            ->where('order.available_actions', fn ($actions) => in_array('accept', $actions->toArray(), true)),
        );

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-status', $order), ['status' => 'accepted'])
        ->assertSessionHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Accepted)
        ->and($product->refresh()->stock)->toBe(3)
        ->and($product->status)->toBe(ProductStatus::Inactive);
});

test('admin suspension and reactivation of an account affects login consistently', function () {
    $admin = ms08RegAdmin();
    $buyer = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update-status', $buyer), ['status' => 'suspended'])
        ->assertRedirect(route('admin.users.show', $buyer));

    $this->post(route('logout'));

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $buyer->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($admin)
        ->patch(route('admin.users.update-status', $buyer), ['status' => 'active'])
        ->assertRedirect(route('admin.users.show', $buyer));

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => $buyer->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($buyer);
});

test('existing category management and seller product deactivation remain intact', function () {
    $admin = ms08RegAdmin();
    [$seller, , $product] = ms08RegSellerProduct();
    $buyer = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/categories/index')
            ->has('categories.data', 1),
        );

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Buah Regresi Admin',
            'description' => 'Buah segar',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories.index'));

    expect(Category::query()->where('name', 'Buah Regresi Admin')->exists())->toBeTrue();

    $this->actingAs($buyer)
        ->get(route('admin.categories.index'))
        ->assertForbidden();

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    expect($product->refresh()->status)->toBe(ProductStatus::Inactive)
        ->and(AuditLog::query()->count())->toBe(0);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
});
