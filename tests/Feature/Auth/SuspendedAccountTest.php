<?php

declare(strict_types=1);

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Passkey;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Passkeys;

function suspendedTestPasskey(User $user, string $credentialId): Passkey
{
    $passkey = new Passkey;
    $passkey->user_id = $user->id;
    $passkey->name = 'Perangkat Uji';
    $passkey->credential_id = $credentialId;
    $passkey->credential = [];

    $passkey->save();

    return $passkey;
}

test('suspended users cannot sign in with password', function () {
    $user = User::factory()->create([
        'status' => UserStatus::Suspended,
    ]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(Fortify::username());

    $this->assertGuest();
});

test('suspended users are logged out from existing sessions', function () {
    $user = User::factory()->create([
        'status' => UserStatus::Suspended,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('suspended users fail admin and seller gates', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Suspended,
    ]);
    $seller = User::factory()->create([
        'status' => UserStatus::Suspended,
    ]);
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'status' => SellerStatus::Active,
    ]);

    expect(Gate::forUser($admin)->allows('admin'))->toBeFalse()
        ->and(Gate::forUser($seller)->allows('seller'))->toBeFalse();
});

test('passkey login is denied for suspended users', function () {
    $suspended = User::factory()->create([
        'status' => UserStatus::Suspended,
    ]);
    $active = User::factory()->create();
    $suspendedPasskey = suspendedTestPasskey($suspended, 'credential-suspended');
    $activePasskey = suspendedTestPasskey($active, 'credential-active');
    $request = Request::create('/passkeys/login', 'POST');

    expect(Passkeys::allowsLogin($request, $suspendedPasskey))->toBeFalse()
        ->and(Passkeys::allowsLogin($request, $activePasskey))->toBeTrue();
});
