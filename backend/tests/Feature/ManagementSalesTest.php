<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\SalesDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ManagementSalesTest extends TestCase
{
    use RefreshDatabase;

    private function loginStaff(): Product
    {
        $this->seed(SalesDemoSeeder::class);
        Sanctum::actingAs(User::where('role', 'staff')->firstOrFail());

        return Product::firstOrFail();
    }

    private function payload(Product $product, int $quantity = 1): array
    {
        return ['customer_name' => 'Khách demo', 'customer_phone' => '0901234567', 'items' => [
            ['product_id' => $product->id, 'quantity' => $quantity],
        ]];
    }

    public function test_sales_endpoints_require_staff_or_admin(): void
    {
        $this->getJson('/api/management/dashboard')->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/management/dashboard')->assertForbidden();
    }

    public function test_order_reserves_stock_and_cancel_returns_it_exactly_once(): void
    {
        $product = $this->loginStaff();
        $stock = $product->stock;
        $id = $this->postJson('/api/management/orders', $this->payload($product))->assertCreated()->json('id');
        $this->assertEquals($stock - 1, $product->fresh()->stock);
        $this->postJson("/api/management/orders/$id/cancel")->assertOk();
        $this->postJson("/api/management/orders/$id/cancel")->assertConflict();
        $this->assertEquals($stock, $product->fresh()->stock);
        $this->getJson('/api/management/dashboard')->assertOk()->assertJsonPath('revenue', 0);
    }

    public function test_insufficient_stock_or_duplicate_items_do_not_create_order(): void
    {
        $product = $this->loginStaff();
        $this->postJson('/api/management/orders', $this->payload($product, $product->stock + 1))->assertUnprocessable();
        $data = $this->payload($product);
        $data['items'][] = $data['items'][0];
        $this->postJson('/api/management/orders', $data)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals($product->stock, $product->fresh()->stock);
    }

    public function test_retrying_order_request_does_not_reserve_stock_twice(): void
    {
        $product = $this->loginStaff();
        $data = $this->payload($product);
        $data['request_key'] = (string) Str::uuid();
        $id = $this->postJson('/api/management/orders', $data)->assertCreated()->json('id');
        $this->postJson('/api/management/orders', $data)->assertCreated()->assertJsonPath('id', $id);
        $this->assertDatabaseCount('orders', 1);
        $this->assertEquals($product->stock - 1, $product->fresh()->stock);
    }

    public function test_paid_revenue_and_deletion_guards(): void
    {
        $product = $this->loginStaff();
        $id = $this->postJson('/api/management/orders', $this->payload($product))->assertCreated()->json('id');
        $this->getJson('/api/management/dashboard')->assertJsonPath('revenue', 0);
        $this->postJson("/api/management/orders/$id/pay")->assertOk();
        $this->postJson("/api/management/orders/$id/pay")->assertConflict();
        $this->getJson('/api/management/dashboard')->assertJsonPath('revenue', $product->price);
        $this->deleteJson('/api/management/products/'.$product->id)->assertConflict();
        $this->deleteJson('/api/management/categories/'.$product->category_id)->assertConflict();
        $this->postJson("/api/management/orders/$id/cancel")->assertOk();
        $this->getJson('/api/management/dashboard')->assertJsonPath('revenue', 0);
    }

    public function test_register_cannot_escalate_role_and_login_issues_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Sen', 'email' => 'sen@example.test', 'password' => 'Password123!',
            'password_confirmation' => 'Password123!', 'role' => 'admin',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->postJson('/api/register', [
            'name' => 'Sen', 'email' => 'sen@example.test', 'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertCreated()->assertJsonPath('user.role', 'customer');
        $this->postJson('/api/login', ['email' => 'sen@example.test', 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/api/login', ['email' => 'sen@example.test', 'password' => 'Password123!'])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_catalog_crud_and_vietnamese_validation(): void
    {
        $this->loginStaff();
        $categoryId = $this->postJson('/api/management/categories', ['name' => 'Danh mục CRUD', 'status' => true])
            ->assertCreated()->json('id');
        $data = ['name' => 'Sản phẩm CRUD', 'sku' => 'DEMO-CRUD', 'category_id' => $categoryId, 'price' => 80000, 'stock' => 5, 'status' => 'active', 'image' => 'storage/products/demo.jpg'];
        $id = $this->postJson('/api/management/products', $data)->assertCreated()->json('id');
        $this->getJson('/api/management/products/'.$id)->assertOk()->assertJsonPath('sku', 'DEMO-CRUD');
        $this->getJson('/api/management/products/'.$id)->assertJsonPath('image', 'storage/products/demo.jpg');
        $this->getJson('/api/management/categories/'.$categoryId)->assertOk()->assertJsonPath('products_count', 1);
        $this->getJson('/api/management/products?search=DEMO-CRUD')->assertOk()->assertJsonPath('total', 1);
        $this->postJson('/api/management/products', $data)->assertUnprocessable()->assertJsonPath('errors.sku.0', 'mã SKU đã được sử dụng.');
        $this->putJson('/api/management/products/'.$id, [...$data, 'stock' => 8])->assertOk()->assertJsonPath('stock', 8);
        $this->putJson('/api/management/products/'.$id, [...$data, 'image' => ''])->assertOk()->assertJsonPath('image', '');
        $this->deleteJson('/api/management/products/'.$id)->assertOk();
        $this->deleteJson('/api/management/categories/'.$categoryId)->assertConflict();
        $emptyId = $this->postJson('/api/management/categories', ['name' => 'Danh mục trống', 'status' => true])->assertCreated()->json('id');
        $this->deleteJson('/api/management/categories/'.$emptyId)->assertOk();
    }

    public function test_soft_deleted_product_can_be_searched_and_restored_with_its_photo_and_stock(): void
    {
        $product = $this->loginStaff();
        $url = '/api/management/products/'.$product->id;
        $this->deleteJson($url)->assertOk();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->getJson('/api/management/products?search='.$product->sku)->assertJsonPath('total', 0);
        $this->getJson('/api/management/products/trashed?search='.$product->sku)->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.image', $product->image);
        $this->postJson('/api/management/orders', $this->payload($product))->assertUnprocessable();
        $this->patchJson($url.'/restore')->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('stock', $product->stock)->assertJsonPath('image', $product->image);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_force_delete_requires_a_trashed_product_without_transactions(): void
    {
        $product = $this->loginStaff();
        $url = '/api/management/products/'.$product->id;
        $this->deleteJson($url.'/force')->assertNotFound();
        $this->deleteJson($url)->assertOk();
        $this->deleteJson($url.'/force')->assertOk();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->patchJson($url.'/restore')->assertNotFound();
    }

    public function test_force_delete_preserves_stock_history_and_order_details(): void
    {
        $product = $this->loginStaff();
        $product->stocks()->create(['type' => 'in', 'quantity' => 1, 'quantity_before' => 0, 'quantity_after' => 1, 'note' => 'Kiểm thử']);
        $url = '/api/management/products/'.$product->id;
        $this->deleteJson($url)->assertOk();
        $this->deleteJson($url.'/force')->assertConflict();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseCount('stocks', 1);

        $other = Product::firstOrFail();
        $this->postJson('/api/management/orders', $this->payload($other))->assertCreated();
        // Dữ liệu có thể đã xóa mềm qua API cũ. Xóa vĩnh viễn vẫn phải giữ quan hệ đơn hàng.
        $other->delete();
        $this->deleteJson('/api/management/products/'.$other->id.'/force')->assertConflict();
        $this->assertDatabaseCount('orders_detail', 1);
    }

    public function test_restore_requires_existing_category_and_brand(): void
    {
        $product = $this->loginStaff();
        $category = $product->category;
        $brand = $product->brand;
        $product->delete();
        $category->delete();
        $url = '/api/management/products/'.$product->id.'/restore';
        $this->patchJson($url)->assertConflict();
        $category->restore();
        $brand->delete();
        $this->patchJson($url)->assertConflict();
        $brand->restore();
        $this->patchJson($url)->assertOk();
    }

    public function test_product_photo_can_be_uploaded_and_kept_when_editing_without_another_file(): void
    {
        $product = $this->loginStaff();
        $data = [
            'name' => $product->name, 'sku' => $product->sku, 'category_id' => $product->category_id,
            'price' => $product->price, 'stock' => $product->stock, 'status' => 'active',
        ];
        $file = UploadedFile::fake()->createWithContent('p071.png', file_get_contents(public_path('products/mam-pet/p071.png')));
        $response = $this->withHeader('Accept', 'application/json')->post('/api/management/products/'.$product->id, [
            ...$data, '_method' => 'PUT', 'image_file' => $file,
        ])->assertOk();
        $image = $response->json('image');
        try {
            $this->assertSame('p071.png', basename($image));
            $this->assertFileExists(public_path($image));
            $this->putJson('/api/management/products/'.$product->id, $data)->assertOk()->assertJsonPath('image', $image);
            $this->withHeader('Accept', 'application/json')->post('/api/management/products/'.$product->id, [
                ...$data, '_method' => 'PUT', 'image_file' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain'),
            ])->assertUnprocessable()->assertJsonValidationErrors('image_file');
            $this->assertSame($image, $product->fresh()->image);
        } finally {
            File::deleteDirectory(dirname(public_path($image)));
        }
    }

    public function test_invalid_second_item_rolls_back_entire_order(): void
    {
        $product = $this->loginStaff();
        $other = Product::where('id', '!=', $product->id)->firstOrFail();
        $payload = $this->payload($product);
        $payload['items'][] = ['product_id' => $other->id, 'quantity' => $other->stock + 1];
        $this->postJson('/api/management/orders', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('orders_detail', 0);
        $this->assertEquals($product->stock, $product->fresh()->stock);
    }
}
