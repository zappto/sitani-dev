<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $email = is_string($email) && trim($email) !== ''
            ? Str::lower(trim($email))
            : 'admin@sitani.test';

        $password = config('admin.password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException(
                'ADMIN_PASSWORD wajib diisi untuk membuat akun admin.',
            );
        }

        $name = config('admin.name');
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = is_string($name) && $name !== '' ? $name : 'SITANI Admin';
        $user->password = Hash::make($password);
        $user->role = UserRole::Admin;
        $user->status = UserStatus::Active;
        $user->email_verified_at ??= Carbon::now();
        $user->save();

        $this->command?->info("Akun admin siap digunakan: {$email}");
    }
}
