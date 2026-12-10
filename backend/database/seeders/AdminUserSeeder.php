<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SHOP_ADMIN_EMAIL');
        $password = env('SHOP_ADMIN_PASSWORD');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! is_string($password) || strlen($password) < 6) {
            throw new RuntimeException('Set SHOP_ADMIN_EMAIL and SHOP_ADMIN_PASSWORD (at least 6 characters).');
        }

        $admin = User::firstOrNew(['email' => $email]);
        if ($admin->exists && $admin->role !== 'admin') {
            throw new RuntimeException('This email is already assigned to a non-admin user.');
        }
        if (! $admin->exists) {
            $admin->fill(['name' => 'Quản trị viên', 'password' => $password]);
            $admin->forceFill(['role' => 'admin'])->save();
        }
    }
}
