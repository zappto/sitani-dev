<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'admin'])
        ->get('/_test/admin', fn (): string => 'ok');
});

test('guests are denied from private routes', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->get('/_test/admin')->assertRedirect(route('login'));
});

test('buyers have default role and active status', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe(UserRole::Buyer)
        ->and($user->status)->toBe(UserStatus::Active)
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->isActive())->toBeTrue();
});

test('buyers cannot access admin routes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/_test/admin')
        ->assertForbidden();
});

test('admins can access admin routes', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get('/_test/admin')
        ->assertOk();
});

test('users cannot update another users profile', function () {
    $user = User::factory()->create();
    $other = User::factory()->create([
        'name' => 'Other User',
        'email' => 'other@example.com',
    ]);

    expect(Gate::forUser($user)->allows('view', $other))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $other))->toBeFalse()
        ->and(Gate::forUser($user)->allows('delete', $other))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $user))->toBeTrue();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Changed Name',
            'email' => $other->email,
        ])
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('profile.edit'));

    expect($other->refresh()->name)->toBe('Other User')
        ->and($other->email)->toBe('other@example.com');
});

test('privileged fields cannot be changed through profile update', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => $user->email,
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Suspended->value,
        ])
        ->assertSessionHasErrors(['role', 'status'])
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->role)->toBe(UserRole::Buyer)
        ->and($user->status)->toBe(UserStatus::Active);
});

test('sellers can only manage their own products', function () {
    $seller = User::factory()->create();
    $other = User::factory()->create();
    $product = new Product;
    $product->seller_id = $seller->id;

    expect(Gate::forUser($seller)->allows('update', $product))->toBeTrue()
        ->and(Gate::forUser($seller)->allows('delete', $product))->toBeTrue()
        ->and(Gate::forUser($other)->allows('update', $product))->toBeFalse()
        ->and(Gate::forUser($other)->allows('delete', $product))->toBeFalse();
});

test('order policies restrict access to the buyer and seller', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $stranger = User::factory()->create();
    $order = new Order;
    $order->buyer_id = $buyer->id;
    $order->seller_id = $seller->id;

    expect(Gate::forUser($buyer)->allows('view', $order))->toBeTrue()
        ->and(Gate::forUser($seller)->allows('view', $order))->toBeTrue()
        ->and(Gate::forUser($stranger)->allows('view', $order))->toBeFalse()
        ->and(Gate::forUser($buyer)->allows('updateStatus', $order))->toBeFalse()
        ->and(Gate::forUser($seller)->allows('updateStatus', $order))->toBeTrue()
        ->and(Gate::forUser($buyer)->allows('cancel', $order))->toBeTrue()
        ->and(Gate::forUser($seller)->allows('cancel', $order))->toBeTrue()
        ->and(Gate::forUser($stranger)->allows('cancel', $order))->toBeFalse();
});
