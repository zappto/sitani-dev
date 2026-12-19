<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registration rejects unknown fields without creating a user', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Unknown Field User',
        'email' => 'unknown-field@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ]);

    $response->assertSessionHasErrors('role');
    $this->assertGuest();
    expect(User::where('email', 'unknown-field@example.com')->exists())->toBeFalse();
});

test('registration is throttled after repeated attempts from the same email and IP', function () {
    $payload = [
        'name' => 'Throttle User',
        'email' => 'register-throttle@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ];

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('register.store'), $payload);
    }

    $this->post(route('register.store'), $payload)->assertTooManyRequests();
});
