<?php

declare(strict_types=1);

use App\Actions\Seller\ActivateSeller;
use App\Data\SellerProfileData;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

test('buyers can activate a seller profile that is immediately active', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('seller.register.store'), [
            'seller_name' => 'Kelompok Tani Makmur',
            'description' => 'Sayuran segar harian',
            'contact' => '081234567890',
            'location' => 'Semarang',
            'latitude' => '-6.9932',
            'longitude' => '110.4203',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.profile.edit'));

    $profile = $user->refresh()->sellerProfile;

    expect($profile)->not->toBeNull()
        ->and($profile->user_id)->toBe($user->id)
        ->and($profile->seller_name)->toBe('Kelompok Tani Makmur')
        ->and($profile->description)->toBe('Sayuran segar harian')
        ->and($profile->contact)->toBe('081234567890')
        ->and($profile->location)->toBe('Semarang')
        ->and($profile->latitude)->toBe('-6.9932000')
        ->and($profile->longitude)->toBe('110.4203000')
        ->and($profile->status)->toBe(SellerStatus::Active)
        ->and($user->role)->toBe(UserRole::Buyer)
        ->and($user->status)->toBe(UserStatus::Active);
});

test('activation accepts optional fields as null', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('seller.register.store'), [
            'seller_name' => 'Petani Mandiri',
            'description' => '',
            'contact' => '+6281234567890',
            'location' => 'Demak',
            'latitude' => '',
            'longitude' => '',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.profile.edit'));

    $profile = $user->refresh()->sellerProfile;

    expect($profile)->not->toBeNull()
        ->and($profile->description)->toBeNull()
        ->and($profile->latitude)->toBeNull()
        ->and($profile->longitude)->toBeNull()
        ->and($profile->status)->toBe(SellerStatus::Active);
});

test('seller registration and profile pages expose activation form and saved profile', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('seller.register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('seller/register'));

    $profile = SellerProfile::factory()->create([
        'user_id' => $user->id,
        'seller_name' => 'Kelompok Tani Makmur',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
        'status' => SellerStatus::Active,
    ]);

    $this->actingAs($user)
        ->get(route('seller.profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/profile')
            ->where('seller.seller_name', 'Kelompok Tani Makmur')
            ->where('seller.contact', '081234567890')
            ->where('seller.location', 'Semarang')
            ->where('seller.latitude', '-6.9932000')
            ->where('seller.longitude', '110.4203000')
            ->where('seller.status', 'active')
            ->where('publicProfileUrl', route('sellers.show', $profile)),
        );
});

test('repeat activation does not duplicate or modify an existing seller profile', function () {
    $user = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $user->id,
        'seller_name' => 'Nama Awal',
        'status' => SellerStatus::Active,
    ]);

    $this
        ->actingAs($user)
        ->post(route('seller.register.store'), [
            'seller_name' => 'Nama Baru',
            'description' => 'Deskripsi baru',
            'contact' => '089999999999',
            'location' => 'Kudus',
        ])
        ->assertRedirect(route('seller.profile.edit'));

    expect(SellerProfile::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and($profile->refresh()->seller_name)->toBe('Nama Awal')
        ->and($profile->status)->toBe(SellerStatus::Active);
});

test('activation action is idempotent for concurrent requests on the same user', function () {
    $user = User::factory()->create();
    $action = app(ActivateSeller::class);

    $first = $action->handle($user, SellerProfileData::fromValidated([
        'seller_name' => 'Kelompok Tani Pertama',
        'description' => 'Sayuran segar',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ]));

    $second = $action->handle($user, SellerProfileData::fromValidated([
        'seller_name' => 'Kelompok Tani Kedua',
        'description' => 'Buah segar',
        'contact' => '089999999999',
        'location' => 'Kudus',
        'latitude' => '-6.8048',
        'longitude' => '110.8405',
    ]));

    expect($second->is($first))->toBeTrue()
        ->and($second->seller_name)->toBe('Kelompok Tani Pertama')
        ->and($second->contact)->toBe('081234567890')
        ->and(SellerProfile::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('activation action leaves an existing suspended profile unchanged', function () {
    $user = User::factory()->create();
    $profile = SellerProfile::factory()->suspended()->create([
        'user_id' => $user->id,
        'seller_name' => 'Seller Ditangguhkan',
    ]);

    $result = app(ActivateSeller::class)->handle($user, SellerProfileData::fromValidated([
        'seller_name' => 'Coba Aktif Lagi',
        'description' => 'Deskripsi baru',
        'contact' => '089999999999',
        'location' => 'Kudus',
        'latitude' => '-6.8048',
        'longitude' => '110.8405',
    ]));

    expect($result->is($profile))->toBeTrue()
        ->and($result->refresh()->status)->toBe(SellerStatus::Suspended)
        ->and($result->seller_name)->toBe('Seller Ditangguhkan')
        ->and(SellerProfile::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('suspended sellers cannot reactivate themselves through the registration endpoint', function () {
    $user = User::factory()->create();
    $profile = SellerProfile::factory()->suspended()->create([
        'user_id' => $user->id,
        'seller_name' => 'Seller Ditangguhkan',
    ]);

    $this
        ->actingAs($user)
        ->get(route('seller.register'))
        ->assertRedirect(route('seller.profile.edit'));

    $this
        ->actingAs($user)
        ->post(route('seller.register.store'), [
            'seller_name' => 'Coba Aktif Lagi',
            'contact' => '081234567890',
            'location' => 'Semarang',
        ])
        ->assertRedirect(route('seller.profile.edit'));

    expect(SellerProfile::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and($profile->refresh()->seller_name)->toBe('Seller Ditangguhkan')
        ->and($profile->status)->toBe(SellerStatus::Suspended)
        ->and($user->refresh()->isSeller())->toBeFalse();
});

test('activation rejects invalid inputs without creating a seller profile', function (array $payload, string $field) {
    $user = User::factory()->create();

    $valid = [
        'seller_name' => 'Kelompok Tani Makmur',
        'description' => 'Sayuran segar',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ];

    $this
        ->actingAs($user)
        ->from(route('seller.register'))
        ->post(route('seller.register.store'), [...$valid, ...$payload])
        ->assertSessionHasErrors($field)
        ->assertRedirect(route('seller.register'));

    expect(SellerProfile::query()->where('user_id', $user->id)->exists())->toBeFalse();
})->with([
    'missing seller name' => [['seller_name' => ''], 'seller_name'],
    'seller name too long' => [['seller_name' => str_repeat('a', 256)], 'seller_name'],
    'description too long' => [['description' => str_repeat('a', 1001)], 'description'],
    'contact letters' => [['contact' => 'abc'], 'contact'],
    'contact too short' => [['contact' => '123'], 'contact'],
    'contact with spaces' => [['contact' => '+62 81234567890'], 'contact'],
    'contact too long' => [['contact' => '+1234567890123456'], 'contact'],
    'missing location' => [['location' => ''], 'location'],
    'location too long' => [['location' => str_repeat('a', 256)], 'location'],
    'latitude too low' => [['latitude' => '-91', 'longitude' => '110.4203'], 'latitude'],
    'latitude too high' => [['latitude' => '91', 'longitude' => '110.4203'], 'latitude'],
    'latitude not numeric' => [['latitude' => 'abc', 'longitude' => '110.4203'], 'latitude'],
    'longitude too low' => [['latitude' => '-6.9932', 'longitude' => '-181'], 'longitude'],
    'longitude too high' => [['latitude' => '-6.9932', 'longitude' => '181'], 'longitude'],
    'latitude only' => [['latitude' => '-6.9932', 'longitude' => ''], 'longitude'],
    'longitude only' => [['latitude' => '', 'longitude' => '110.4203'], 'latitude'],
]);

test('privileged and unknown fields are rejected during activation', function () {
    $user = User::factory()->create();
    $other = User::factory()->create([
        'name' => 'Other User',
        'email' => 'other@example.com',
    ]);

    $this
        ->actingAs($user)
        ->from(route('seller.register'))
        ->post(route('seller.register.store'), [
            'seller_name' => 'Kelompok Tani Makmur',
            'contact' => '081234567890',
            'location' => 'Semarang',
            'id' => $other->id,
            'user_id' => $other->id,
            'status' => 'suspended',
            'role' => 'admin',
        ])
        ->assertSessionHasErrors(['id', 'user_id', 'status', 'role'])
        ->assertRedirect(route('seller.register'));

    expect(SellerProfile::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(SellerProfile::query()->where('user_id', $other->id)->exists())->toBeFalse()
        ->and($user->refresh()->role)->toBe(UserRole::Buyer)
        ->and($other->refresh()->name)->toBe('Other User');
});

test('seller can update their own profile and clear optional fields', function () {
    $user = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $user->id,
        'seller_name' => 'Nama Lama',
        'description' => 'Deskripsi lama',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
        'status' => SellerStatus::Active,
    ]);

    $this
        ->actingAs($user)
        ->patch(route('seller.profile.update'), [
            'seller_name' => '  Nama Baru  ',
            'description' => '   ',
            'contact' => ' 082345678901 ',
            'location' => '  Kudus ',
            'latitude' => '',
            'longitude' => '',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.profile.edit'));

    $profile->refresh();

    expect($profile->seller_name)->toBe('Nama Baru')
        ->and($profile->description)->toBeNull()
        ->and($profile->contact)->toBe('082345678901')
        ->and($profile->location)->toBe('Kudus')
        ->and($profile->latitude)->toBeNull()
        ->and($profile->longitude)->toBeNull()
        ->and($profile->status)->toBe(SellerStatus::Active)
        ->and($profile->user_id)->toBe($user->id);
});

test('profile update rejects privileged fields and invalid values without changing data', function () {
    $user = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $user->id,
        'seller_name' => 'Nama Awal',
        'status' => SellerStatus::Active,
    ]);

    $this
        ->actingAs($user)
        ->from(route('seller.profile.edit'))
        ->patch(route('seller.profile.update'), [
            'seller_name' => 'Nama Diubah',
            'contact' => '081234567890',
            'location' => 'Semarang',
            'status' => 'suspended',
            'user_id' => User::factory()->create()->id,
        ])
        ->assertSessionHasErrors(['status', 'user_id'])
        ->assertRedirect(route('seller.profile.edit'));

    expect($profile->refresh()->seller_name)->toBe('Nama Awal')
        ->and($profile->status)->toBe(SellerStatus::Active)
        ->and($profile->user_id)->toBe($user->id);
});

test('seller profile ownership is enforced by policy and routes', function () {
    $owner = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $owner->id,
        'seller_name' => 'Milik Pemilik',
    ]);
    $other = User::factory()->create();

    expect(Gate::forUser($owner)->allows('update', $profile))->toBeTrue()
        ->and(Gate::forUser($other)->allows('update', $profile))->toBeFalse();

    $this
        ->actingAs($other)
        ->patch(route('seller.profile.update'), [
            'seller_name' => 'Diambil Alih',
            'contact' => '081234567890',
            'location' => 'Semarang',
        ])
        ->assertRedirect(route('seller.register'));

    expect($profile->refresh()->seller_name)->toBe('Milik Pemilik')
        ->and(SellerProfile::query()->where('user_id', $other->id)->exists())->toBeFalse();
});

test('buyers without a seller profile are redirected to the activation page', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('seller.profile.edit'))
        ->assertRedirect(route('seller.register'));

    $this
        ->actingAs($user)
        ->patch(route('seller.profile.update'), [
            'seller_name' => 'Belum Terdaftar',
            'contact' => '081234567890',
            'location' => 'Semarang',
        ])
        ->assertRedirect(route('seller.register'));

    expect(SellerProfile::query()->where('user_id', $user->id)->exists())->toBeFalse();
});

test('seller write endpoints are throttled', function () {
    $user = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $user->id]);

    $payload = [
        'seller_name' => 'Kelompok Tani Makmur',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ];

    for ($attempt = 0; $attempt < 60; $attempt++) {
        $this
            ->actingAs($user)
            ->patch(route('seller.profile.update'), $payload)
            ->assertRedirect(route('seller.profile.edit'));
    }

    $this
        ->actingAs($user)
        ->patch(route('seller.profile.update'), $payload)
        ->assertTooManyRequests();
});
