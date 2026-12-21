<?php

declare(strict_types=1);

use App\Models\User;

test('guests are redirected from home to the product catalog', function () {
    $this->get(route('home'))->assertRedirect(route('products.index'));
});

test('authenticated users are redirected from home to the product catalog', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertRedirect(route('products.index'));
});
