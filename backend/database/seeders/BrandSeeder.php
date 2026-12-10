<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        Brand::withTrashed()->firstOrCreate(['name' => 'Măm Pet'], ['slug' => 'mam-pet', 'description' => 'Thương hiệu demo', 'image' => '']);
    }
}
