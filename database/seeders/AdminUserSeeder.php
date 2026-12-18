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

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $email = is_string($email) && trim($email) !== ''
            ? Str::lower(trim($email))
            : 'admin@sitani.test';

        $password = config('admin.password');
        $generatedPassword = null;

        if (! is_string($password) || $password === '') {
            $password = Str::password(16);
            $generatedPassword = $password;
        }

        $name = config('admin.name');
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = is_string($name) && $name !== '' ? $name : 'SITANI Admin';
        $user->password = Hash::make($password);
        $user->role = UserRole::Admin;
        $user->status = UserStatus::Active;
        $user->email_verified_at ??= Carbon::now();
        $user->save();

        if ($generatedPassword !== null) {
            $this->command?->info("Akun admin dibuat atau diperbarui: {$email}");
            $this->command?->warn("Kata sandi sementara: {$generatedPassword}");
        } else {
            $this->command?->info("Akun admin siap digunakan: {$email}");
        }
    }
}
