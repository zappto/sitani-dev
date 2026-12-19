<?php

declare(strict_types=1);

use App\Models\User;

test('users have nullable profile location columns', function () {
    $user = User::factory()->create([
        'phone' => '08123456789',
        'address' => 'Semarang',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
    ])->refresh();

    expect($user->phone)->toBe('08123456789')
        ->and($user->address)->toBe('Semarang')
        ->and($user->latitude)->toBe('-6.9932000')
        ->and($user->longitude)->toBe('110.4203000');

    $empty = User::factory()->create();

    expect($empty->fresh()->phone)->toBeNull()
        ->and($empty->fresh()->address)->toBeNull()
        ->and($empty->fresh()->latitude)->toBeNull()
        ->and($empty->fresh()->longitude)->toBeNull();
});
