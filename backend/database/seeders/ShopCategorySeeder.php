<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class ShopCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['hat-kho'=>'Hạt khô','pate'=>'Pate','cat-ve-sinh'=>'Cát vệ sinh','sua-dinh-duong'=>'Sữa & dinh dưỡng','do-choi'=>'Đồ chơi','phu-kien'=>'Phụ kiện'] as $slug=>$name) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => '', 'image' => '']);
        }
    }
}
