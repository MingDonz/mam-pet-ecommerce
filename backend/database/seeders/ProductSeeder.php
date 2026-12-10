<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $brand = Brand::withTrashed()->where('name', 'Măm Pet')->firstOrFail();
        if ($brand->trashed()) {
            return;
        }
        foreach (Category::whereIn('slug', ['hat-kho', 'pate', 'phu-kien-thu-cung'])->get() as $category) {
            foreach (range(1, 4) as $number) {
                // Tìm cả sản phẩm đã xóa mềm để seed lại không tạo trùng SKU hoặc tự khôi phục.
                Product::withTrashed()->firstOrCreate(['sku' => strtoupper($category->slug).'-'.$number], [
                    'name' => $category->name.' cho '.($number % 2 ? 'chó' : 'mèo').' #'.$number,
                    'category_id' => $category->id, 'brand_id' => $brand->id,
                    'description' => 'Sản phẩm demo', 'price' => 45000 * $number,
                    'discount' => 0, 'discount_price' => 45000 * $number,
                    'stock' => $number * 2, 'image' => '',
                ]);
            }
        }
    }
}
