<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\CatalogFixtureSeeder;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_only_include_visible_roots_and_children_in_order(): void
    {
        $this->seed(CatalogFixtureSeeder::class);
        $this->getJson('/api/categories')
            ->assertOk()
            ->assertExactJson(['data' => [
                ['id' => Category::where('slug', 'dien-thoai')->value('id'), 'name' => 'Điện thoại', 'slug' => 'dien-thoai', 'icon' => null, 'sort_order' => 10, 'children' => []],
                ['id' => Category::where('slug', 'phu-kien')->value('id'), 'name' => 'Phụ kiện', 'slug' => 'phu-kien', 'icon' => null, 'sort_order' => 20, 'children' => [
                    ['id' => Category::where('slug', 'tai-nghe')->value('id'), 'name' => 'Tai nghe', 'slug' => 'tai-nghe', 'icon' => null, 'sort_order' => 10],
                    ['id' => Category::where('slug', 'sac-cap')->value('id'), 'name' => 'Sạc - Cáp', 'slug' => 'sac-cap', 'icon' => null, 'sort_order' => 20],
                ]],
            ]]);
    }

    public function test_category_details_use_slug_and_return_404_for_missing_or_hidden_categories(): void
    {
        config(['app.debug' => false]);

        $this->seed(CatalogFixtureSeeder::class);
        $this->getJson('/api/categories/phu-kien')->assertOk()->assertJsonPath('data.children.0.slug', 'tai-nghe');
        $this->getJson('/api/categories/tai-nghe')->assertOk()->assertJsonPath('data.children', []);
        $this->getJson('/api/categories/khong-co-that')->assertNotFound()->assertExactJson(['message' => 'Không tìm thấy danh mục.']);
        $this->getJson('/api/categories/danh-muc-an')->assertNotFound();
        $this->getJson('/api/categories/phu-kien-noi-bo')->assertNotFound();
    }

    public function test_brands_only_expose_public_fields_of_visible_brands(): void
    {
        $this->seed(CatalogFixtureSeeder::class);
        $this->getJson('/api/brands')->assertOk()->assertExactJson(['data' => [[
            'id' => Brand::where('name', 'Minh An')->value('id'),
            'name' => 'Minh An',
            'description' => 'Thương hiệu mẫu',
            'image' => 'minh-an.jpg',
        ]]]);
    }

    public function test_products_include_twelve_distinct_records_per_page_with_pagination_metadata(): void
    {
        $this->seed(CatalogFixtureSeeder::class);
        $first = $this->getJson('/api/products')->assertOk()->assertJsonCount(12, 'data');
        $second = $this->getJson('/api/products?page=2')->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 12)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']])
            ->assertJsonMissingPath('data.0.category_id')
            ->assertJsonMissingPath('data.0.brand_id');

        $this->assertEmpty(array_intersect(
            array_column($first->json('data'), 'id'),
            array_column($second->json('data'), 'id'),
        ));
    }
}
