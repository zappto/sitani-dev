<?php

declare(strict_types=1);

use App\Data\UpdateProfileData;

test('maps validated profile data', function () {
    $data = UpdateProfileData::fromValidated([
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
        'phone' => '081234567890',
        'address' => 'Semarang',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ]);

    expect($data->name)->toBe('Siti Aminah')
        ->and($data->email)->toBe('siti@example.com')
        ->and($data->phone)->toBe('081234567890')
        ->and($data->address)->toBe('Semarang')
        ->and($data->latitude)->toBe(-6.9932)
        ->and($data->longitude)->toBe(110.4203);
});

test('maps blank optional profile values to null', function () {
    $data = UpdateProfileData::fromValidated([
        'name' => 'Siti',
        'email' => 'siti@example.com',
        'phone' => '',
        'address' => null,
        'latitude' => null,
        'longitude' => '',
    ]);

    expect($data->phone)->toBeNull()
        ->and($data->address)->toBeNull()
        ->and($data->latitude)->toBeNull()
        ->and($data->longitude)->toBeNull();
});
