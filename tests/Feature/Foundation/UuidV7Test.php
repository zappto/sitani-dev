<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Passkey;
use App\Models\Product;
use App\Models\User;

test('domain models generate uuid version 7 primary keys', function () {
    $user = User::factory()->create();
    $product = new Product;
    $order = new Order;
    $passkey = new Passkey;

    $uuidV7 = '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    expect($user->id)->toMatch($uuidV7)
        ->and($product->newUniqueId())->toMatch($uuidV7)
        ->and($order->newUniqueId())->toMatch($uuidV7)
        ->and($passkey->newUniqueId())->toMatch($uuidV7);
});
