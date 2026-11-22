<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\PostCategory;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $user = User::firstOrCreate(['email' => 'test@example.com'], [
                'name' => 'Test User',
                'password' => Str::random(40),
            ]);

            $category = Category::firstOrCreate(['name' => 'Phụ kiện'], [
                'description' => 'Phụ kiện điện thoại',
                'image' => 'phu-kien.jpg',
            ]);

            $brand = Brand::firstOrCreate(['name' => 'Minh An'], [
                'description' => 'Thương hiệu mẫu',
                'image' => 'minh-an.jpg',
            ]);

            $product = $category->products()->firstOrCreate([
                'name' => 'Cáp USB-C 1 m',
                'brand_id' => $brand->id,
            ], [
                'description' => 'Cáp sạc USB-C dài 1 mét',
                'price' => 120000,
                'discount' => 12000,
                'discount_price' => 108000,
                'stock' => 9,
                'image' => 'cap-usb-c.jpg',
            ]);

            $user->contacts()->firstOrCreate(['phone' => '0900000000'], [
                'address' => 'Địa chỉ mẫu',
                'longitude' => 106,
                'latitude' => 10,
            ]);

            $order = $user->orders()->firstOrCreate(['note' => 'Đơn hàng mẫu Minh An'], [
                'customer_name' => $user->name,
                'phone' => '0900000000',
                'address' => 'Địa chỉ mẫu',
                'total_price' => 108000,
                'status' => 'completed',
            ]);

            $order->details()->firstOrCreate(['product_id' => $product->id], [
                'quantity' => 1,
                'price' => 120000,
                'discount' => 12000,
                'subtotal' => 108000,
            ]);

            $product->stocks()->firstOrCreate(['type' => 'in', 'note' => 'Nhập kho mẫu'], [
                'quantity' => 10,
                'quantity_before' => 0,
                'quantity_after' => 10,
            ]);

            $product->stocks()->firstOrCreate(['type' => 'out', 'note' => 'Xuất kho cho đơn mẫu'], [
                'quantity' => 1,
                'quantity_before' => 10,
                'quantity_after' => 9,
            ]);

            Promotion::firstOrCreate(['category_id' => $category->id, 'description' => 'Ưu đãi phụ kiện mẫu'], [
                'discount_percent' => 10,
            ]);

            $postCategory = PostCategory::firstOrCreate(['name' => 'Tin tức'], [
                'description' => 'Tin tức cửa hàng',
                'image' => 'tin-tuc.jpg',
            ]);

            $user->posts()->firstOrCreate(['slug' => 'chon-cap-sac-usb-c'], [
                'post_cat_id' => $postCategory->id,
                'title' => 'Chọn cáp sạc USB-C',
                'summary' => 'Lưu ý khi chọn cáp sạc',
                'content' => 'Chọn cáp phù hợp với công suất sạc của thiết bị.',
                'thumbnail' => 'cap-usb-c.jpg',
                'status' => 'published',
            ]);

            Page::firstOrCreate(['slug' => 'gioi-thieu'], [
                'title' => 'Giới thiệu',
                'content' => 'Cửa hàng Minh An 24G.',
                'image' => 'minh-an.jpg',
                'status' => 'published',
            ]);

            $menu = Menu::firstOrCreate(['url' => '/'], [
                'name' => 'Trang chủ',
                'icon' => 'home',
                'sort_order' => 1,
                'status' => 'active',
            ]);

            $menu->children()->firstOrCreate(['url' => '/gioi-thieu'], [
                'name' => 'Giới thiệu',
                'icon' => 'info',
                'sort_order' => 1,
                'status' => 'active',
            ]);

            Banner::firstOrCreate(['title' => 'Ưu đãi phụ kiện'], [
                'image' => 'uu-dai-phu-kien.jpg',
                'link' => '/san-pham',
                'status' => 'active',
                'start_date' => now()->startOfDay(),
                'end_date' => now()->addMonthNoOverflow()->endOfDay(),
            ]);
        });
    }
}
