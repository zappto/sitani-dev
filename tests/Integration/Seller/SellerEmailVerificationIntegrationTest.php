<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\SellerProfile;
use App\Models\User;

test('unverified users are redirected from seller registration and profile routes', function () {
    $user = User::factory()->unverified()->create();

    $payload = [
        'seller_name' => 'Kelompok Tani Makmur',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ];

    $this->actingAs($user)
        ->get(route('seller.register'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->post(route('seller.register.store'), $payload)
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->get(route('seller.profile.edit'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->patch(route('seller.profile.update'), $payload)
        ->assertRedirect(route('verification.notice'));

    expect(SellerProfile::query()->where('user_id', $user->id)->exists())->toBeFalse();
});

test('unverified active sellers are redirected from product management routes', function () {
    $user = User::factory()->unverified()->create();
    SellerProfile::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('seller.products.index'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->get(route('seller.products.create'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->post(route('seller.products.store'), [])
        ->assertRedirect(route('verification.notice'));
});

test('unverified admins are redirected from admin routes', function () {
    $admin = User::factory()->unverified()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get(route('admin.categories.index'))
        ->assertRedirect(route('verification.notice'));
});
