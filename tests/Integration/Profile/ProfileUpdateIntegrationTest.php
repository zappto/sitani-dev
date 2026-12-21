<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('profile contact and location fields are persisted', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Siti Aminah',
            'email' => $user->email,
            'phone' => '081234567890',
            'address' => 'Jl. Merdeka No. 1, Semarang',
            'latitude' => '-6.9932',
            'longitude' => '110.4203',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Siti Aminah')
        ->and($user->phone)->toBe('081234567890')
        ->and($user->address)->toBe('Jl. Merdeka No. 1, Semarang')
        ->and($user->latitude)->toBe('-6.9932000')
        ->and($user->longitude)->toBe('110.4203000');
});

test('profile page exposes saved contact and location values', function () {
    $user = User::factory()->create([
        'phone' => '081234567890',
        'address' => 'Semarang',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
    ]);

    $this
        ->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/profile')
            ->where('profile.name', $user->name)
            ->where('profile.email', $user->email)
            ->where('profile.phone', '081234567890')
            ->where('profile.address', 'Semarang')
            ->where('profile.latitude', '-6.9932000')
            ->where('profile.longitude', '110.4203000')
            ->missing('auth.user.phone')
            ->missing('auth.user.address')
            ->missing('auth.user.latitude')
            ->missing('auth.user.longitude')
            ->missing('auth.user.email_verified_at'),
        );
});

test('invalid phone formats are rejected', function (string $phone) {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $phone,
        ]);

    $response
        ->assertSessionHasErrors('phone')
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->phone)->toBeNull();
})->with([
    'letters' => ['abc'],
    'too short' => ['123'],
    'spaces' => ['+62 81234567890'],
]);

test('out of range coordinates are rejected', function (string $latitude, string $longitude, string $field) {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);

    $response
        ->assertSessionHasErrors($field)
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->latitude)->toBeNull()
        ->and($user->longitude)->toBeNull();
})->with([
    'latitude too low' => ['-91', '110.4203', 'latitude'],
    'latitude too high' => ['91', '110.4203', 'latitude'],
    'longitude too low' => ['-6.9932', '-181', 'longitude'],
    'longitude too high' => ['-6.9932', '181', 'longitude'],
]);

test('partial coordinates are rejected', function (array $coordinates, string $missingField) {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            ...$coordinates,
        ]);

    $response
        ->assertSessionHasErrors($missingField)
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->latitude)->toBeNull()
        ->and($user->longitude)->toBeNull();
})->with([
    'latitude only' => [['latitude' => '-6.9932'], 'longitude'],
    'longitude only' => [['longitude' => '110.4203'], 'latitude'],
]);

test('optional profile fields can be cleared to null', function () {
    $user = User::factory()->create([
        'phone' => '081234567890',
        'address' => 'Semarang',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '',
            'address' => '',
            'latitude' => '',
            'longitude' => '',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->phone)->toBeNull()
        ->and($user->address)->toBeNull()
        ->and($user->latitude)->toBeNull()
        ->and($user->longitude)->toBeNull();
});

test('unknown and privileged profile fields are rejected without touching another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create([
        'name' => 'Other User',
        'email' => 'other@example.com',
        'phone' => '089999999999',
    ]);

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Changed Name',
            'email' => $user->email,
            'id' => $other->id,
            'user_id' => $other->id,
            'role' => 'admin',
            'status' => 'suspended',
        ]);

    $response
        ->assertSessionHasErrors(['id', 'user_id', 'role', 'status'])
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->name)->not->toBe('Changed Name')
        ->and($other->refresh()->name)->toBe('Other User')
        ->and($other->refresh()->email)->toBe('other@example.com')
        ->and($other->refresh()->phone)->toBe('089999999999');
});

test('register login update profile and logout flow works end to end', function () {
    $this->post(route('register.store'), [
        'name' => 'Flow User',
        'email' => 'flow@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();

    $this->post(route('login.store'), [
        'email' => 'flow@example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $user = User::where('email', 'flow@example.com')->firstOrFail();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Flow User Updated',
            'email' => 'flow-updated@example.com',
            'phone' => '081234567890',
            'address' => 'Semarang',
            'latitude' => '-6.9932',
            'longitude' => '110.4203',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->email)->toBe('flow-updated@example.com')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->phone)->toBe('081234567890')
        ->and($user->latitude)->toBe('-6.9932000');

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();

    $this->post(route('login.store'), [
        'email' => 'flow-updated@example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});
