<?php

declare(strict_types=1);

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

test('product write and upload limiter blocks excessive writes', function () {
    $seller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $seller->id]);

    RateLimiter::increment(md5('product-writes'.$seller->id.'|127.0.0.1'), amount: 30);

    $this->actingAs($seller)
        ->post(route('seller.products.store'))
        ->assertTooManyRequests();
});
