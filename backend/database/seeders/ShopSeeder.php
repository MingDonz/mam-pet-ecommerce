<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $owner = User::firstOrNew(['email' => 'shop@example.com']);
        if (! $owner->exists) {
            $owner->fill(['name' => 'Chủ shop demo', 'password' => 'password']);
            $owner->forceFill(['role' => 'shop'])->save();
        }
        if ($owner->role !== 'shop') {
            return;
        }

        foreach ([
            ['Măm Pet Quận 1', 'Quận 1', 10.775, 106.700],
            ['Pate & Hạt', 'Quận 3', 10.781, 106.685],
            ['Góc Mèo Bình Thạnh', 'Bình Thạnh', 10.803, 106.711],
            ['Nhà Mèo Phú Nhuận', 'Phú Nhuận', 10.800, 106.680],
            ['Tiệm Mèo Quận 7', 'Quận 7', 10.744, 106.713],
            ['Miu Pet Tân Bình', 'Tân Bình', 10.799, 106.652],
        ] as [$name, $address, $latitude, $longitude]) {
            $shop = $owner->shops()->withTrashed()->firstOrNew(compact('name'));
            if (! $shop->exists) {
                $shop->fill(compact('address', 'latitude', 'longitude') + [
                    'opening_time' => '08:00', 'closing_time' => '21:00',
                ])->forceFill(['status' => 'approved']);
                $owner->shops()->save($shop);
            }
        }
    }
}
