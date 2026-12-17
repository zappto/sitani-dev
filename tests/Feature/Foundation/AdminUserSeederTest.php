<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;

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

test('admin seeder creates an admin with generated password when credentials are not configured', function () {
    config()->set('admin.name', null);
    config()->set('admin.email', null);
    config()->set('admin.password', null);

    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'admin@sitani.test')->firstOrFail();

    expect($admin->name)->toBe('SITANI Admin')
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->status)->toBe(UserStatus::Active)
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and($admin->password)->not->toBe('');
});
