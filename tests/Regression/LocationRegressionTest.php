<?php

declare(strict_types=1);

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Http;

test('profile manual coordinates still save when geoapify is unavailable', function () {
    config()->set('services.geoapify.key', null);
    Http::fake();

    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Petani Mandiri',
            'email' => $user->email,
            'address' => 'Semarang',
            'latitude' => '-6.9932',
            'longitude' => '110.4203',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->address)->toBe('Semarang')
        ->and($user->latitude)->toBe('-6.9932000')
        ->and($user->longitude)->toBe('110.4203000');

    Http::assertNothingSent();
});

test('seller manual location still saves without calling geoapify', function () {
    config()->set('services.geoapify.key', null);
    Http::fake();

    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('seller.register.store'), [
            'seller_name' => 'Kelompok Tani Mandiri',
            'contact' => '081234567890',
            'location' => 'Kudus',
            'latitude' => '-6.8048',
            'longitude' => '110.8405',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.profile.edit'));

    $profile = $user->refresh()->sellerProfile;

    expect($profile)->not->toBeNull()
        ->and($profile->location)->toBe('Kudus')
        ->and($profile->latitude)->toBe('-6.8048000')
        ->and($profile->longitude)->toBe('110.8405000');

    Http::assertNothingSent();
});

test('clearing coordinates on an existing seller profile remains possible offline', function () {
    config()->set('services.geoapify.key', null);
    Http::fake();

    $user = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $user->id,
        'location' => 'Semarang',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
    ]);

    $this
        ->actingAs($user)
        ->patch(route('seller.profile.update'), [
            'seller_name' => $profile->seller_name,
            'contact' => $profile->contact,
            'location' => 'Semarang',
            'latitude' => '',
            'longitude' => '',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.profile.edit'));

    $profile->refresh();

    expect($profile->latitude)->toBeNull()
        ->and($profile->longitude)->toBeNull();

    Http::assertNothingSent();
});
