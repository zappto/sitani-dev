<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('shared auth user exposes only allowlisted identity fields', function () {
    $user = User::factory()->create([
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
        'role' => UserRole::Admin,
        'phone' => '081234567890',
        'address' => 'Jl. Merdeka No. 1',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.name', 'Siti Aminah')
            ->where('auth.user.email', 'siti@example.com')
            ->missing('auth.user.id')
            ->missing('auth.user.role')
            ->missing('auth.user.status')
            ->missing('auth.user.phone')
            ->missing('auth.user.address')
            ->missing('auth.user.latitude')
            ->missing('auth.user.longitude')
            ->missing('auth.user.email_verified_at')
            ->missing('auth.user.two_factor_enabled')
            ->missing('auth.user.created_at')
            ->missing('auth.user.updated_at')
            ->missing('auth.user.avatar')
            ->where('auth.isAdmin', true)
            ->where('auth.isSeller', false),
        );
});

test('guests receive a null shared auth user', function () {
    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
            ->where('auth.isAdmin', false)
            ->where('auth.isSeller', false),
        );
});
