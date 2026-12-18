<?php

declare(strict_types=1);

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'seller'])
        ->get('/_test/seller', fn (): string => 'ok');
});

test('guests are redirected from seller protected routes', function () {
    $this->get('/_test/seller')->assertRedirect(route('login'));
});

test('buyers without an active seller profile are forbidden from seller routes', function () {
    $buyer = User::factory()->create();
    $suspendedUser = User::factory()->create();
    SellerProfile::factory()->suspended()->create(['user_id' => $suspendedUser->id]);

    expect(Gate::forUser($buyer)->allows('seller'))->toBeFalse()
        ->and(Gate::forUser($suspendedUser)->allows('seller'))->toBeFalse();

    $this->actingAs($buyer)->get('/_test/seller')->assertForbidden();
    $this->actingAs($suspendedUser)->get('/_test/seller')->assertForbidden();
});

test('active sellers are allowed through the seller gate and middleware', function () {
    $seller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $seller->id]);

    expect(Gate::forUser($seller)->allows('seller'))->toBeTrue();

    $this->actingAs($seller)->get('/_test/seller')->assertOk();
});
