<?php

declare(strict_types=1);

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('sellers can still update their buyer profile without losing seller status', function () {
    $seller = User::factory()->create([
        'name' => 'Nama Awal',
        'email' => 'seller@example.com',
    ]);
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani Makmur',
        'status' => SellerStatus::Active,
    ]);

    $this
        ->actingAs($seller)
        ->patch(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'seller@example.com',
            'phone' => '081234567890',
            'address' => 'Semarang',
            'latitude' => '-6.9932',
            'longitude' => '110.4203',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $seller->refresh();

    expect($seller->name)->toBe('Nama Baru')
        ->and($seller->phone)->toBe('081234567890')
        ->and($seller->role)->toBe(UserRole::Buyer)
        ->and($seller->status)->toBe(UserStatus::Active)
        ->and($seller->isSeller())->toBeTrue()
        ->and($profile->refresh()->seller_name)->toBe('Kelompok Tani Makmur')
        ->and($profile->status)->toBe(SellerStatus::Active);
});

test('sellers cannot escalate account fields through the buyer profile endpoint', function () {
    $seller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $seller->id]);

    $this
        ->actingAs($seller)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Nama Diubah',
            'email' => $seller->email,
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Suspended->value,
        ])
        ->assertSessionHasErrors(['role', 'status'])
        ->assertRedirect(route('profile.edit'));

    $seller->refresh();

    expect($seller->role)->toBe(UserRole::Buyer)
        ->and($seller->status)->toBe(UserStatus::Active)
        ->and($seller->isSeller())->toBeTrue();
});

test('product ownership policy remains restricted to the owning seller', function () {
    $seller = User::factory()->create();
    $otherSeller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $seller->id]);
    SellerProfile::factory()->create(['user_id' => $otherSeller->id]);
    $product = Product::factory()->create(['seller_id' => $seller->id]);

    expect(Gate::forUser($seller)->allows('seller'))->toBeTrue()
        ->and(Gate::forUser($otherSeller)->allows('seller'))->toBeTrue()
        ->and(Gate::forUser($seller)->allows('update', $product))->toBeTrue()
        ->and(Gate::forUser($seller)->allows('delete', $product))->toBeTrue()
        ->and(Gate::forUser($otherSeller)->allows('update', $product))->toBeFalse()
        ->and(Gate::forUser($otherSeller)->allows('delete', $product))->toBeFalse();
});

test('suspended sellers stay suspended and hidden from the public profile', function () {
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->suspended()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Seller Ditangguhkan',
    ]);

    $this
        ->actingAs($seller)
        ->post(route('seller.register.store'), [
            'seller_name' => 'Nama Pengganti',
            'contact' => '081234567890',
            'location' => 'Semarang',
        ])
        ->assertRedirect(route('seller.profile.edit'));

    expect($profile->refresh()->status)->toBe(SellerStatus::Suspended)
        ->and($seller->refresh()->isSeller())->toBeFalse();

    $this->get(route('sellers.show', $profile))->assertNotFound();
});

test('guest access boundaries for seller routes and public profiles stay intact', function () {
    $profile = SellerProfile::factory()->create();

    $this->get(route('seller.register'))->assertRedirect(route('login'));
    $this->get(route('seller.profile.edit'))->assertRedirect(route('login'));
    $this->post(route('seller.register.store'), [
        'seller_name' => 'Tanpa Login',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ])->assertRedirect(route('login'));

    $this->get(route('sellers.show', $profile))->assertOk();
});
