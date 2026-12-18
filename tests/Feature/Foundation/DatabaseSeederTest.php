<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('database seeder can run repeatedly without duplicating users', function () {
    config()->set('admin.email', null);
    config()->set('admin.password', null);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('email', 'test@example.com')->count())->toBe(1)
        ->and(User::query()->where('email', 'admin@sitani.test')->count())->toBe(1);
});
