<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['hat-kho' => 'Hạt khô', 'pate' => 'Pate', 'phu-kien-thu-cung' => 'Phụ kiện thú cưng'] as $slug => $name) {
            Category::withTrashed()->firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => '', 'image' => '']);
        }
    }
}
