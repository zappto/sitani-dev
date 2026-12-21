<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function ms07Seller(array $profileOverrides = [], array $userOverrides = []): SellerProfile
{
    $seller = User::factory()->create(array_merge([
        'name' => 'Nama Akun Privat',
        'phone' => '081111111111',
    ], $userOverrides));

    return SellerProfile::factory()->create(array_merge([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani Komunikasi',
        'description' => 'Sayuran segar harian',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ], $profileOverrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms07Product(SellerProfile $profile, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $profile->user_id,
        'name' => 'Bayam Segar',
        'description' => 'Sayuran hijau segar',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 12,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ], $overrides));
}

test('product detail exposes a sanitized WhatsApp link containing the product name', function () {
    $profile = ms07Seller();
    $seller = User::query()->findOrFail($profile->user_id);
    $product = ms07Product($profile, ['name' => 'Bayam & Segar? #1']);
    $expectedMessage = 'Halo, saya ingin bertanya tentang Bayam & Segar? #1 di SITANI.';
    $expectedUrl = 'https://wa.me/6281234567890?text='.rawurlencode($expectedMessage);

    $response = $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->where('product.seller.contact', '081234567890')
            ->where('product.seller.whatsapp_url', $expectedUrl)
            ->missing('product.seller.user_id')
            ->missing('product.seller.email')
            ->missing('product.seller.private_phone'),
        );

    $url = $response->inertiaProps('product.seller.whatsapp_url');
    $query = parse_url((string) $url, PHP_URL_QUERY);

    expect($query)->toBeString();

    parse_str((string) $query, $parameters);

    expect($parameters)->toBe(['text' => $expectedMessage]);

    $html = $response->getContent();

    expect($html)->not->toContain((string) $seller->email)
        ->and($html)->not->toContain((string) $seller->name)
        ->and($html)->not->toContain('081111111111');
});

test('public seller profile exposes a sanitized WhatsApp link from seller contact', function () {
    $profile = ms07Seller(['contact' => '+6281234567891']);
    $expectedUrl = 'https://wa.me/6281234567891?text='.rawurlencode(
        'Halo, saya ingin bertanya tentang produk Anda di SITANI.',
    );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show')
            ->where('seller.contact', '+6281234567891')
            ->where('seller.whatsapp_url', $expectedUrl)
            ->missing('seller.user_id')
            ->missing('seller.email')
            ->missing('seller.private_phone'),
        );
});

test('legacy invalid seller contacts produce no WhatsApp link on public pages', function (string $contact) {
    $profile = ms07Seller(['contact' => $contact]);
    $product = ms07Product($profile);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('product.seller.whatsapp_url', null));

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('seller.whatsapp_url', null));
})->with([
    'letters' => 'abc',
    'scheme injection' => 'javascript:alert(1)',
    'query injection' => '081234567890?text=evil',
    'too short' => '1234567',
    'too long' => '1234567890123456',
]);

test('buyer data is not included in seller communication links or public seller props', function () {
    $profile = ms07Seller();
    $product = ms07Product($profile);
    $buyer = User::factory()->create([
        'name' => 'Buyer Rahasia',
        'email' => 'buyer-rahasia@example.com',
        'phone' => '089999999999',
    ]);

    $response = $this->actingAs($buyer)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.seller.whatsapp_url', 'https://wa.me/6281234567890?text='
                .rawurlencode('Halo, saya ingin bertanya tentang Bayam Segar di SITANI.')),
        );

    $whatsappUrl = (string) $response->inertiaProps('product.seller.whatsapp_url');

    expect($whatsappUrl)->not->toContain((string) $buyer->email)
        ->and($whatsappUrl)->not->toContain((string) $buyer->name)
        ->and($whatsappUrl)->not->toContain('089999999999');

    $this->actingAs($buyer)
        ->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('seller.whatsapp_url', 'https://wa.me/6281234567890?text='
                .rawurlencode('Halo, saya ingin bertanya tentang produk Anda di SITANI.'))
            ->missing('seller.user_id')
            ->missing('seller.email')
            ->missing('seller.private_phone'),
        );
});

test('seller contact update is reflected in both public communication pages', function () {
    $profile = ms07Seller();
    $seller = User::query()->findOrFail($profile->user_id);
    $product = ms07Product($profile);

    $this->actingAs($seller)
        ->patch(route('seller.profile.update'), [
            'seller_name' => 'Kelompok Tani Komunikasi Baru',
            'contact' => '+6281234567891',
            'location' => 'Ungaran',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.profile.edit'));

    $expectedProductUrl = 'https://wa.me/6281234567891?text='
        .rawurlencode('Halo, saya ingin bertanya tentang Bayam Segar di SITANI.');
    $expectedSellerUrl = 'https://wa.me/6281234567891?text='
        .rawurlencode('Halo, saya ingin bertanya tentang produk Anda di SITANI.');

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.seller.contact', '+6281234567891')
            ->where('product.seller.whatsapp_url', $expectedProductUrl),
        );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('seller.contact', '+6281234567891')
            ->where('seller.whatsapp_url', $expectedSellerUrl),
        );

    $this->get(route('products.show', $product))
        ->assertDontSee('wa.me/6281234567890');
});

test('inactive products and suspended sellers are not reachable for communication', function () {
    $inactiveProfile = ms07Seller();
    $inactiveProduct = ms07Product($inactiveProfile, ['status' => ProductStatus::Inactive]);

    $this->get(route('products.show', $inactiveProduct))->assertNotFound();

    $suspendedProfile = ms07Seller(['status' => SellerStatus::Suspended]);
    $this->get(route('sellers.show', $suspendedProfile))->assertNotFound();

    $suspendedUser = ms07Seller([], ['status' => UserStatus::Suspended]);
    $this->get(route('sellers.show', $suspendedUser))->assertNotFound();
});
