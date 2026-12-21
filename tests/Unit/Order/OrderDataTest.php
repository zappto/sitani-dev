<?php

declare(strict_types=1);

use App\Data\OrderData;

test('parses and normalizes validated order data', function () {
    $data = OrderData::fromValidated([
        'product_id' => '  0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f  ',
        'quantity' => '3',
        'notes' => '  Ambil sore hari  ',
        'idempotency_key' => '  0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e80  ',
    ]);

    expect($data->productId)->toBe('0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f')
        ->and($data->quantity)->toBe(3)
        ->and($data->notes)->toBe('Ambil sore hari')
        ->and($data->idempotencyKey)->toBe('0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e80');
});

test('converts blank optional notes to null', function () {
    $data = OrderData::fromValidated([
        'product_id' => '0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f',
        'quantity' => 1,
        'notes' => '   ',
        'idempotency_key' => '0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e80',
    ]);

    expect($data->quantity)->toBe(1)
        ->and($data->notes)->toBeNull();
});
