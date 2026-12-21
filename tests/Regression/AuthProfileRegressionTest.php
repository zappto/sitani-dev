<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('registration rejects duplicate email without creating another user', function () {
    $existing = User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->post(route('register.store'), [
        'name' => 'Duplicate User',
        'email' => 'taken@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(User::where('email', 'taken@example.com')->count())->toBe(1)
        ->and($existing->fresh()->name)->not->toBe('Duplicate User');
});

test('login rejects wrong credentials and keeps the guest unauthenticated', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('logout clears the session and private routes redirect to login', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});

test('changing email resets verification and allows login with the new email', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => 'NEW@Example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->email)->toBe('new@example.com')
        ->and($user->email_verified_at)->toBeNull();

    $this->post(route('logout'));
    $this->assertGuest();

    $this->post(route('login.store'), [
        'email' => 'NEW@Example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('keeping the same email preserves verification status', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => $user->email,
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('users cannot view or update another user profile', function () {
    $user = User::factory()->create();
    $other = User::factory()->create([
        'name' => 'Other User',
        'email' => 'other@example.com',
    ]);

    expect(Gate::forUser($user)->allows('view', $other))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $other))->toBeFalse()
        ->and(Gate::forUser($user)->allows('delete', $other))->toBeFalse();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Hijacked Name',
            'email' => $other->email,
            'id' => $other->id,
            'user_id' => $other->id,
        ])
        ->assertSessionHasErrors(['email', 'id', 'user_id'])
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->name)->not->toBe('Hijacked Name')
        ->and($other->refresh()->name)->toBe('Other User')
        ->and($other->refresh()->email)->toBe('other@example.com');
});
