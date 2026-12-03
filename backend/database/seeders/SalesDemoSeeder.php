<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SalesDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (['admin', 'staff'] as $role) {
                $user = User::firstOrCreate(['email' => $role.'@mampet.test'], [
                    'name' => $role === 'admin' ? 'Quản trị viên' : 'Nhân viên bán hàng', 'password' => 'Demo12345!',
                ]);
                $user->forceFill(['role' => $role])->save();
            }
            $brand = Brand::firstOrCreate(['name' => 'Măm Pet'], ['description' => 'Dữ liệu demo', 'image' => '']);
            foreach (['hat-kho' => 'Hạt khô', 'pate' => 'Pate', 'phu-kien-thu-cung' => 'Phụ kiện thú cưng'] as $slug => $name) {
                $category = Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => '', 'image' => '']);
                foreach (range(1, 4) as $number) {
                    Product::firstOrCreate(['sku' => strtoupper($slug).'-'.$number], [
                        'name' => $name.' cho '.($number % 2 ? 'chó' : 'mèo').' #'.$number,
                        'category_id' => $category->id, 'brand_id' => $brand->id, 'description' => 'Sản phẩm demo',
                        'price' => 45000 * $number, 'discount' => 0, 'discount_price' => 45000 * $number,
                        'stock' => $number * 2, 'image' => '',
                    ]);
                }
            }
        });

        $this->call(SalesProductImagesSeeder::class);
    }
}
