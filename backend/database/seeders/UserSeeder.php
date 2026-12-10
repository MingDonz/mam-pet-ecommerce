<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin' => 'Quản trị viên', 'staff' => 'Nhân viên bán hàng', 'customer' => 'Khách hàng demo'] as $role => $name) {
            $user = User::firstOrCreate(['email' => $role.'@mampet.test'], [
                'name' => $name, 'password' => 'Demo12345!',
            ]);
            if ($user->wasRecentlyCreated) {
                $user->forceFill(['role' => $role])->save();
            }
        }
    }
}
