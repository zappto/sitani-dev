<?php

declare(strict_types=1);

use App\Data\SellerProfileData;

test('parses and normalizes validated seller profile data', function () {
    $data = SellerProfileData::fromValidated([
        'seller_name' => '  Kelompok Tani Makmur  ',
        'description' => '  Sayuran segar harian  ',
        'contact' => ' 081234567890 ',
        'location' => '  Semarang ',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ]);

    expect($data->sellerName)->toBe('Kelompok Tani Makmur')
        ->and($data->description)->toBe('Sayuran segar harian')
        ->and($data->contact)->toBe('081234567890')
        ->and($data->location)->toBe('Semarang')
        ->and($data->latitude)->toBe(-6.9932)
        ->and($data->longitude)->toBe(110.4203);
});

test('converts blank optional seller profile values to null', function () {
    $data = SellerProfileData::fromValidated([
        'seller_name' => 'Petani Mandiri',
        'description' => '   ',
        'contact' => '081234567890',
        'location' => 'Demak',
        'latitude' => null,
        'longitude' => '',
    ]);

    expect($data->description)->toBeNull()
        ->and($data->latitude)->toBeNull()
        ->and($data->longitude)->toBeNull();
});
