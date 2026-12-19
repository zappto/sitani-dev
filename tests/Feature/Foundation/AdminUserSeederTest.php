<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

test('admin seeder creates an admin from configured credentials', function () {
    config()->set('admin.name', 'Admin SITANI');
    config()->set('admin.email', 'admin@example.com');
    config()->set('admin.password', 'secret-password');

    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    $admins = User::query()->where('email', 'admin@example.com')->get();

    expect($admins)->toHaveCount(1);

    $admin = $admins->firstOrFail();

    expect($admin->name)->toBe('Admin SITANI')
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->status)->toBe(UserStatus::Active)
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('secret-password', $admin->password))->toBeTrue();
});

test('admin seeder requires a configured password', function () {
    config()->set('admin.name', null);
    config()->set('admin.email', null);
    config()->set('admin.password', null);

    expect(fn () => $this->seed(AdminUserSeeder::class))
        ->toThrow(
            RuntimeException::class,
            'ADMIN_PASSWORD wajib diisi untuk membuat akun admin.',
        );

    expect(
        User::query()->where('email', 'admin@sitani.test')->exists(),
    )->toBeFalse();
});

test('admin seeder does not print the configured password', function () {
    config()->set('admin.name', 'Admin SITANI');
    config()->set('admin.email', 'admin@example.com');
    config()->set('admin.password', 'secret-password');

    $exitCode = Artisan::call('db:seed', [
        '--class' => AdminUserSeeder::class,
        '--force' => true,
    ]);
    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->not->toContain('secret-password');
});
