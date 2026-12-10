<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_only_creates_sales_and_framework_tables(): void
    {
        foreach (['users', 'category', 'brands', 'products', 'orders', 'orders_detail', 'stocks', 'personal_access_tokens'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        foreach (['posts', 'posts_category', 'banner', 'menus', 'pages', 'contacts', 'promotions'] as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
    }

    public function test_default_seeder_creates_demo_orders_once_without_resetting_data(): void
    {
        $this->seed();
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('products', 12);
        $this->assertDatabaseCount('orders', 3);
        $this->assertDatabaseCount('orders_detail', 3);
        $this->assertSame(1, Product::where('sku', 'HAT-KHO-1')->firstOrFail()->stock);
        $this->assertSame(3, Product::where('sku', 'PATE-2')->firstOrFail()->stock);
        $this->assertSame(6, Product::where('sku', 'PHU-KIEN-THU-CUNG-3')->firstOrFail()->stock);
        $this->assertSame(1, Order::where('status', 'paid')->count());

        $product = Product::where('sku', 'HAT-KHO-3')->firstOrFail();
        $product->update(['stock' => 11, 'image' => 'products/uploads/custom.jpg', 'name' => 'Sản phẩm đã sửa']);
        $deleted = Product::where('sku', 'HAT-KHO-4')->firstOrFail();
        $deleted->delete();
        $this->seed();
        $this->assertDatabaseCount('products', 12);
        $this->assertDatabaseCount('orders', 3);
        $this->assertSame(1, Product::where('sku', 'HAT-KHO-1')->firstOrFail()->stock);
        $this->assertSame(11, $product->fresh()->stock);
        $this->assertSame('products/uploads/custom.jpg', $product->fresh()->image);
        $this->assertSame('Sản phẩm đã sửa', $product->fresh()->name);
        $this->assertSoftDeleted($deleted);
    }

    public function test_cleanup_supports_an_existing_database_and_can_restore_its_empty_tables(): void
    {
        foreach (glob(database_path('legacy-migrations/*_*.php')) as $file) {
            (require $file)->up();
            DB::table('migrations')->insert(['migration' => pathinfo($file, PATHINFO_FILENAME), 'batch' => 1]);
        }
        $migration = require database_path('migrations/2026_12_03_000002_remove_unused_content_tables.php');
        $migration->up();
        $this->assertFalse(Schema::hasTable('posts'));
        $this->assertFalse(Schema::hasTable('contacts'));
        $this->assertTrue(Schema::hasTable('products'));
        $migration->down();
        foreach (['posts', 'posts_category', 'banner', 'menus', 'pages', 'contacts', 'promotions'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_cleanup_checks_all_tables_before_removing_any_of_them(): void
    {
        Schema::create('posts', fn (Blueprint $table) => $table->id());
        Schema::create('banner', fn (Blueprint $table) => $table->id());
        DB::table('banner')->insert(['id' => 1]);
        $migration = require database_path('migrations/2026_12_03_000002_remove_unused_content_tables.php');
        try {
            $migration->up();
            $this->fail('Cleanup must stop when content data exists.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('banner', $error->getMessage());
            $this->assertTrue(Schema::hasTable('posts'));
            $this->assertTrue(Schema::hasTable('banner'));
        }
    }
}
