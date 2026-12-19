<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;

test('database seeder can run repeatedly without duplicating users', function () {
    config()->set('admin.email', null);
    config()->set('admin.password', 'secret-password');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('email', 'test@example.com')->count())->toBe(1)
        ->and(User::query()->where('email', 'admin@sitani.test')->count())->toBe(1);
});

test('database seeder does not create the demo user in production', function () {
    config()->set('admin.email', null);
    config()->set('admin.password', 'secret-password');

    app()->detectEnvironment(fn (): string => 'production');

    try {
        $exitCode = Artisan::call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ]);

        expect($exitCode)->toBe(0)
            ->and(
                User::query()->where('email', 'test@example.com')->exists(),
            )->toBeFalse()->and(
                User::query()->where('email', 'admin@sitani.test')->exists(),
            )->toBeTrue();
    } finally {
        app()->detectEnvironment(fn (): string => 'testing');
    }
});
