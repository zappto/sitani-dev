<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function productSeller(?SellerProfile $profile = null): User
{
    $seller = User::factory()->create();
    $profile ??= SellerProfile::factory()->create(['user_id' => $seller->id]);

    if ($profile->user_id !== $seller->id) {
        $profile->user_id = $seller->id;
        $profile->save();
    }

    return $seller;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function productPayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'name' => 'Bayam Segar',
        'description' => 'Sayuran hijau segar',
        'category_id' => $category->id,
        'price' => '5000',
        'unit' => 'ikat',
        'stock' => '12',
        'location' => 'Semarang',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ], $overrides);
}

test('active sellers can create a product with image and active category', function () {
    Storage::fake('public');
    $seller = productSeller();
    $category = Category::factory()->create(['name' => 'Sayuran']);

    $this->actingAs($seller)
        ->post(route('seller.products.store'), productPayload($category, [
            'image' => productImageUpload(),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.products.index'));

    $product = Product::query()->where('seller_id', $seller->id)->firstOrFail();

    expect($product->name)->toBe('Bayam Segar')
        ->and($product->description)->toBe('Sayuran hijau segar')
        ->and($product->category_id)->toBe($category->id)
        ->and($product->price)->toBe(5000)
        ->and($product->unit)->toBe('ikat')
        ->and($product->stock)->toBe(12)
        ->and($product->location)->toBe('Semarang')
        ->and($product->latitude)->toBe('-6.9932000')
        ->and($product->longitude)->toBe('110.4203000')
        ->and($product->status)->toBe(ProductStatus::Active)
        ->and($product->image)->toBeString()
        ->and($product->image)->toStartWith('products/');

    Storage::disk('public')->assertExists($product->image);

    $this->actingAs($seller)
        ->get(route('seller.products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/products/index')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.name', 'Bayam Segar')
            ->where('products.data.0.status', 'active')
            ->where('products.data.0.category.id', $category->id)
            ->where('products.data.0.category.name', 'Sayuran')
            ->where('products.data.0.image_url', Storage::disk('public')->url($product->image)),
        );
});

test('seller product forms expose active categories and current inactive category on edit', function () {
    $seller = productSeller();
    $active = Category::factory()->create(['name' => 'Sayuran']);
    $inactive = Category::factory()->inactive()->create(['name' => 'Kategori Lama']);

    $this->actingAs($seller)
        ->get(route('seller.products.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/products/create')
            ->has('categories', 1)
            ->where('categories.0.id', $active->id)
            ->where('categories.0.name', 'Sayuran')
            ->where('categories.0.status', 'active'),
        );

    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $inactive->id,
        'name' => 'Produk Lama',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
    ]);

    $this->actingAs($seller)
        ->get(route('seller.products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/products/edit')
            ->where('product.id', $product->id)
            ->where('product.name', 'Produk Lama')
            ->where('product.category_id', $inactive->id)
            ->where('product.latitude', '-6.9932000')
            ->where('product.longitude', '110.4203000')
            ->where('product.status', 'active')
            ->has('categories', 2),
        );
});

test('seller product forms cap category options to one hundred', function () {
    $seller = productSeller();
    Category::factory()->count(105)->create();

    $this->actingAs($seller)
        ->get(route('seller.products.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/products/create')
            ->has('categories', 100),
        );
});

test('product creation rejects invalid fields without persisting product or file', function (array $overrides, array $errorFields) {
    Storage::fake('public');
    $seller = productSeller();
    $category = Category::factory()->create();

    $this->actingAs($seller)
        ->from(route('seller.products.create'))
        ->post(route('seller.products.store'), productPayload($category, array_merge([
            'image' => productImageUpload(),
        ], $overrides)))
        ->assertSessionHasErrors($errorFields)
        ->assertRedirect(route('seller.products.create'));

    expect(Product::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'missing name' => [['name' => ''], ['name']],
    'name too long' => [['name' => str_repeat('a', 256)], ['name']],
    'description too long' => [['description' => str_repeat('a', 1001)], ['description']],
    'missing category' => [['category_id' => ''], ['category_id']],
    'nonexistent category' => [['category_id' => '00000000-0000-7000-8000-000000000000'], ['category_id']],
    'invalid category uuid' => [['category_id' => 'not-a-uuid'], ['category_id']],
    'price zero' => [['price' => '0'], ['price']],
    'price negative' => [['price' => '-100'], ['price']],
    'price not integer' => [['price' => '12.5'], ['price']],
    'missing price' => [['price' => ''], ['price']],
    'unit missing' => [['unit' => ''], ['unit']],
    'unit too long' => [['unit' => str_repeat('a', 51)], ['unit']],
    'stock negative' => [['stock' => '-1'], ['stock']],
    'stock not integer' => [['stock' => 'sepuluh'], ['stock']],
    'missing stock' => [['stock' => ''], ['stock']],
    'location missing' => [['location' => ''], ['location']],
    'location too long' => [['location' => str_repeat('a', 256)], ['location']],
    'latitude only' => [['longitude' => ''], ['longitude']],
    'longitude only' => [['latitude' => ''], ['latitude']],
    'latitude out of range' => [['latitude' => '91'], ['latitude']],
    'longitude out of range' => [['longitude' => '181'], ['longitude']],
    'status payload rejected' => [['status' => 'inactive'], ['status']],
    'seller id payload rejected' => [['seller_id' => '00000000-0000-7000-8000-000000000000'], ['seller_id']],
    'id payload rejected' => [['id' => '00000000-0000-7000-8000-000000000000'], ['id']],
    'user id payload rejected' => [['user_id' => '00000000-0000-7000-8000-000000000000'], ['user_id']],
]);

test('product creation rejects inactive category', function () {
    Storage::fake('public');
    $seller = productSeller();
    $inactive = Category::factory()->inactive()->create();

    $this->actingAs($seller)
        ->from(route('seller.products.create'))
        ->post(route('seller.products.store'), productPayload($inactive, [
            'image' => productImageUpload(),
        ]))
        ->assertSessionHasErrors(['category_id'])
        ->assertRedirect(route('seller.products.create'));

    expect(Product::query()->count())->toBe(0);
});

test('product creation rejects missing, non image, and svg uploads', function () {
    Storage::fake('public');
    $seller = productSeller();
    $category = Category::factory()->create();

    $payloads = [
        'missing image' => productPayload($category),
        'text file' => productPayload($category, [
            'image' => UploadedFile::fake()->createWithContent('catatan.txt', 'bukan gambar'),
        ]),
        'svg file' => productPayload($category, [
            'image' => UploadedFile::fake()->createWithContent(
                'produk.svg',
                '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>',
            ),
        ]),
    ];

    foreach ($payloads as $payload) {
        $this->actingAs($seller)
            ->from(route('seller.products.create'))
            ->post(route('seller.products.store'), $payload)
            ->assertSessionHasErrors(['image'])
            ->assertRedirect(route('seller.products.create'));
    }

    expect(Product::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('sellers can update their own product, replace image, and clear optional fields', function () {
    Storage::fake('public');
    Storage::disk('public')->put('products/old.png', 'old-image');
    $seller = productSeller();
    $oldCategory = Category::factory()->create(['name' => 'Sayuran']);
    $newCategory = Category::factory()->create(['name' => 'Buah-buahan']);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $oldCategory->id,
        'name' => 'Nama Awal',
        'description' => 'Deskripsi awal',
        'price' => 5000,
        'stock' => 10,
        'image' => 'products/old.png',
        'location' => 'Semarang',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
        'status' => ProductStatus::Active,
    ]);

    $this->actingAs($seller)
        ->patch(route('seller.products.update', $product), productPayload($newCategory, [
            'name' => '  Bayam Organik  ',
            'description' => '   ',
            'price' => '7500',
            'unit' => 'kg',
            'stock' => '0',
            'location' => '  Ungaran  ',
            'latitude' => '',
            'longitude' => '',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.products.edit', $product));

    $product->refresh();

    expect($product->name)->toBe('Bayam Organik')
        ->and($product->description)->toBeNull()
        ->and($product->category_id)->toBe($newCategory->id)
        ->and($product->price)->toBe(7500)
        ->and($product->unit)->toBe('kg')
        ->and($product->stock)->toBe(0)
        ->and($product->location)->toBe('Ungaran')
        ->and($product->latitude)->toBeNull()
        ->and($product->longitude)->toBeNull()
        ->and($product->image)->toBe('products/old.png')
        ->and($product->isOrderable())->toBeFalse();

    Storage::disk('public')->assertExists('products/old.png');

    $this->actingAs($seller)
        ->patch(route('seller.products.update', $product), productPayload($newCategory, [
            'image' => productImageUpload('new.png'),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.products.edit', $product));

    $product->refresh();

    expect($product->image)->not->toBe('products/old.png')
        ->and($product->image)->toStartWith('products/');

    Storage::disk('public')->assertMissing('products/old.png');
    Storage::disk('public')->assertExists($product->image);
});

test('product update keeps an inactive current category but rejects a different inactive category', function () {
    Storage::fake('public');
    $seller = productSeller();
    $currentInactive = Category::factory()->inactive()->create(['name' => 'Kategori Saat Ini']);
    $otherInactive = Category::factory()->inactive()->create(['name' => 'Kategori Lain']);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $currentInactive->id,
        'image' => 'products/current.png',
    ]);

    $this->actingAs($seller)
        ->patch(route('seller.products.update', $product), productPayload($currentInactive, [
            'name' => 'Nama Baru',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.products.edit', $product));

    expect($product->refresh()->name)->toBe('Nama Baru')
        ->and($product->category_id)->toBe($currentInactive->id);

    $this->actingAs($seller)
        ->from(route('seller.products.edit', $product))
        ->patch(route('seller.products.update', $product), productPayload($otherInactive, [
            'name' => 'Ditolak',
        ]))
        ->assertSessionHasErrors(['category_id'])
        ->assertRedirect(route('seller.products.edit', $product));

    expect($product->refresh()->name)->toBe('Nama Baru')
        ->and($product->category_id)->toBe($currentInactive->id);
});

test('product update rejects unknown fields', function () {
    Storage::fake('public');
    $seller = productSeller();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'name' => 'Nama Awal',
    ]);

    $this->actingAs($seller)
        ->from(route('seller.products.edit', $product))
        ->patch(route('seller.products.update', $product), productPayload($category, [
            'status' => 'inactive',
            'seller_id' => '00000000-0000-7000-8000-000000000000',
        ]))
        ->assertSessionHasErrors(['status', 'seller_id'])
        ->assertRedirect(route('seller.products.edit', $product));

    expect($product->refresh()->status)->toBe(ProductStatus::Active)
        ->and($product->name)->toBe('Nama Awal');
});

test('other sellers cannot view, update, or deactivate a product they do not own', function () {
    Storage::fake('public');
    $owner = productSeller();
    $intruder = productSeller();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'seller_id' => $owner->id,
        'category_id' => $category->id,
        'name' => 'Milik Owner',
        'status' => ProductStatus::Active,
    ]);

    $this->actingAs($intruder)
        ->get(route('seller.products.edit', $product))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->patch(route('seller.products.update', $product), productPayload($category, [
            'name' => 'Direbut',
        ]))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->patch(route('seller.products.update', $product), productPayload($category, [
            'status' => 'inactive',
        ]))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->delete(route('seller.products.destroy', $product))
        ->assertForbidden();

    expect($product->refresh()->name)->toBe('Milik Owner')
        ->and($product->status)->toBe(ProductStatus::Active);
});

test('guests, buyers, and suspended sellers cannot access seller product routes', function () {
    $owner = productSeller();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'seller_id' => $owner->id,
        'category_id' => $category->id,
        'image' => 'products/a.png',
    ]);

    $this->get(route('seller.products.index'))->assertRedirect(route('login'));
    $this->get(route('seller.products.create'))->assertRedirect(route('login'));
    $this->post(route('seller.products.store'), productPayload($category))->assertRedirect(route('login'));
    $this->get(route('seller.products.edit', $product))->assertRedirect(route('login'));
    $this->patch(route('seller.products.update', $product), productPayload($category))->assertRedirect(route('login'));
    $this->delete(route('seller.products.destroy', $product))->assertRedirect(route('login'));

    $buyer = User::factory()->create();
    $suspended = productSeller(SellerProfile::factory()->suspended()->create());

    foreach ([$buyer, $suspended] as $user) {
        $this->actingAs($user)->get(route('seller.products.index'))->assertForbidden();
        $this->actingAs($user)->get(route('seller.products.create'))->assertForbidden();
        $this->actingAs($user)->post(route('seller.products.store'), productPayload($category))->assertForbidden();
        $this->actingAs($user)->get(route('seller.products.edit', $product))->assertForbidden();
        $this->actingAs($user)->patch(route('seller.products.update', $product), productPayload($category))->assertForbidden();
        $this->actingAs($user)->delete(route('seller.products.destroy', $product))->assertForbidden();
    }

    expect($product->refresh()->status)->toBe(ProductStatus::Active);
});

test('deleting a product deactivates it without removing the row and hides it from public seller profile', function () {
    Storage::fake('public');
    $seller = productSeller();
    $profile = $seller->sellerProfile()->firstOrFail();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'name' => 'Bayam Akan Nonaktif',
        'status' => ProductStatus::Active,
        'stock' => 5,
    ]);

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    expect(Product::query()->whereKey($product->id)->exists())->toBeTrue()
        ->and($product->refresh()->status)->toBe(ProductStatus::Inactive)
        ->and($product->isOrderable())->toBeFalse();

    $this->actingAs($seller)
        ->get(route('seller.products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.status', 'inactive'),
        );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show')
            ->has('products.data', 0),
        );

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    expect($product->refresh()->status)->toBe(ProductStatus::Inactive);
});

test('active products are orderable only when stock is available', function () {
    $seller = productSeller();
    $category = Category::factory()->inactive()->create();

    $inStock = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'status' => ProductStatus::Active,
        'stock' => 1,
    ]);
    $outOfStock = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'status' => ProductStatus::Active,
        'stock' => 0,
    ]);
    $inactive = Product::factory()->inactive()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'stock' => 10,
    ]);

    expect($inStock->isOrderable())->toBeTrue()
        ->and($outOfStock->isOrderable())->toBeFalse()
        ->and($inactive->isOrderable())->toBeFalse()
        ->and($inStock->imageUrl())->toBeNull();
});

test('seller product index is paginated by twelve and scoped to the seller', function () {
    $seller = productSeller();
    $otherSeller = productSeller();
    $category = Category::factory()->create();

    Product::factory()->count(13)->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
    ]);
    Product::factory()->create([
        'seller_id' => $otherSeller->id,
        'category_id' => $category->id,
        'name' => 'Produk Seller Lain',
    ]);

    $this->actingAs($seller)
        ->get(route('seller.products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 12)
            ->where('products.meta.total', 13),
        );

    $this->actingAs($seller)
        ->get(route('seller.products.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.meta.current_page', 2)
            ->where('products.data.0.name', fn (string $name): bool => $name !== 'Produk Seller Lain'),
        );
});
