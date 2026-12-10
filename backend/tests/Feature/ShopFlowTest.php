<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_shop_inventory_and_approved_shop_interactions(): void
    {
        Storage::fake('public');
        $this->seed(\Database\Seeders\ShopCategorySeeder::class);
        $owner = User::factory()->create(['role' => 'shop']);
        $shop = $owner->shops()->create(['name' => 'Măm', 'address' => 'Q1', 'latitude' => 10, 'longitude' => 106]);
        Sanctum::actingAs($owner);
        $product = $this->postJson("/api/my-shops/$shop->id/products", [
            'category_id' => Category::firstOrFail()->id,
            'name' => 'Hạt', 'price' => 10000, 'stock' => 2,
        ])->assertCreated()->json('id');
        $image = $this->post("/api/my-shops/$shop->id/images", ['image' => UploadedFile::fake()->createWithContent('shop.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/k9sAAAAASUVORK5CYII='))], ['Accept' => 'application/json'])->assertCreated()->json();
        Storage::disk('public')->assertExists($image['path']);

        Sanctum::actingAs(User::factory()->create(['role' => 'shop']));
        $this->deleteJson("/api/products/$product")->assertNotFound();
        $this->deleteJson('/api/shop-images/'.$image['id'])->assertNotFound();
        $this->postJson("/api/shops/$shop->id/favorite")->assertNotFound();
        $shop->forceFill(['status' => 'approved'])->save();

        Sanctum::actingAs($owner);
        $this->postJson("/api/shops/$shop->id/reviews", ['rating' => 4])->assertForbidden();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/shops/$shop->id/reviews", ['rating' => 4])->assertCreated();
        $this->postJson("/api/shops/$shop->id/reviews", ['rating' => 5])->assertOk();
        $this->assertDatabaseCount('reviews', 1);
        $this->postJson("/api/shops/$shop->id/favorite")->assertJsonPath('favorited', true);
        $this->postJson("/api/shops/$shop->id/favorite")->assertJsonPath('favorited', false);
        $this->getJson("/api/shops/$shop->id")->assertOk()->assertJsonCount(1, 'products');

        $shop->forceFill(['status' => 'suspended'])->save();
        $this->getJson("/api/shops/$shop->id")->assertNotFound();
        $this->postJson("/api/shops/$shop->id/reviews", ['rating' => 4])->assertNotFound();
    }
}
