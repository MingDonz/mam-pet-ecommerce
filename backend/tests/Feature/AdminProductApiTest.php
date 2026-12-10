<?php

namespace Tests\Feature;

use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\CatalogFixtureSeeder;
use Tests\TestCase;

class AdminProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_admin_routes_require_an_admin_token(): void
    {
        $this->getJson('/api/admin/products')->assertUnauthorized();
        $customer = User::factory()->create();
        $this->withToken($customer->createToken('test')->plainTextToken)
            ->getJson('/api/admin/products')->assertForbidden();
    }

    public function test_admin_can_create_list_update_and_restore_product(): void
    {
        $this->seed(CatalogFixtureSeeder::class);
        $this->authenticateAdmin();
        $sample = Product::firstOrFail();
        $payload = [
            'name' => 'Sản phẩm CRUD',
            'category_id' => $sample->category_id,
            'brand_id' => $sample->brand_id,
            'description' => 'Mô tả',
            'image' => 'product.jpg',
            'price' => 100000,
            'discount' => 10000,
            'stock' => 5,
        ];

        $id = $this->postJson('/api/admin/products', $payload)
            ->assertCreated()->assertJsonPath('data.discount_price', 90000)
            ->json('data.id');
        $url = "/api/admin/products/$id";

        $this->getJson('/api/admin/products?keyword=CRUD&per_page=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.per_page', 1);
        $this->getJson($url)->assertOk()->assertJsonPath('data.brand_id', $sample->brand_id);
        $this->patchJson($url, ['price' => 120000])
            ->assertOk()->assertJsonPath('data.discount_price', 110000);
        $this->patchJson($url, ['price' => 1])->assertUnprocessable()
            ->assertJsonValidationErrors('discount');
        $this->patchJson($url, ['category_id' => 999999])->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->deleteJson($url)->assertOk();
        $this->assertSoftDeleted('products', ['id' => $id]);
        $this->getJson($url)->assertNotFound();
        $this->getJson('/api/admin/products/trashed?keyword=CRUD')
            ->assertOk()->assertJsonPath('data.0.id', $id);
        $this->patchJson("$url/restore")->assertOk();
        $this->getJson($url)->assertOk();
        $this->deleteJson($url)->assertOk();
        $this->deleteJson("$url/force")->assertOk();
        $this->assertDatabaseMissing('products', ['id' => $id]);
    }

    public function test_force_delete_preserves_product_referenced_by_order_or_stock(): void
    {
        $this->seed(CatalogFixtureSeeder::class);
        $this->authenticateAdmin();
        $product = Product::has('orderDetails')->firstOrFail();
        $url = "/api/admin/products/{$product->id}";

        $this->deleteJson($url)->assertOk();
        $this->deleteJson("$url/force")->assertUnprocessable();
        $this->assertSoftDeleted($product);
        $this->assertDatabaseHas('orders_detail', ['product_id' => $product->id]);
        $this->assertDatabaseHas('stocks', ['product_id' => $product->id]);
        $this->assertTrue(OrderDetail::where('product_id', $product->id)->firstOrFail()->product->trashed());
        $this->assertTrue(Stock::where('product_id', $product->id)->firstOrFail()->product->trashed());
    }

    private function authenticateAdmin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->withToken($admin->createToken('test')->plainTextToken);
    }
}
