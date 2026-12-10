<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SalesProductImagesSeeder extends Seeder
{
    public function run(): void
    {
        $images = json_decode(file_get_contents(database_path('data/sales-product-images.json')), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($images) {
            foreach ($images as $image) {
                $product = Product::where('sku', $image['sku'])->lockForUpdate()->first();
                if (! $product) {
                    continue;
                }

                if (! $product->image) {
                    $product->image = $image['image'];
                }
                // Chỉ đổi tên placeholder do seeder tạo. Giữ tên người dùng đã chỉnh sửa.
                if ($product->name === $image['previous_name']) {
                    $product->name = $image['name'];
                }
                $product->save();
            }
        });
    }
}
