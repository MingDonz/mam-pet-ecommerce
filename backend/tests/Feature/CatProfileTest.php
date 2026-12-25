<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_cat_endpoints(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $cat = $owner->cats()->create(['name' => 'Mướp']);

        $this->getJson('/api/cats')->assertUnauthorized();
        $this->postJson('/api/cats', ['name' => 'Bông'])->assertUnauthorized();
        $this->getJson("/api/cats/{$cat->id}")->assertUnauthorized();
        $this->putJson("/api/cats/{$cat->id}", ['name' => 'Bông'])->assertUnauthorized();
        $this->patchJson("/api/cats/{$cat->id}", ['name' => 'Bông'])->assertUnauthorized();
        $this->deleteJson("/api/cats/{$cat->id}")->assertUnauthorized();
    }

    public function test_customer_can_crud_own_cats_and_soft_delete(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $other->cats()->create(['name' => 'Mèo nhà hàng xóm']);

        Sanctum::actingAs($owner);

        $created = $this->postJson('/api/cats', [
            'user_id' => $other->id,
            'name' => 'Miu',
            'birth_date' => '2024-05-01',
            'gender' => 'female',
            'current_weight_kg' => 3.45,
            'current_food' => 'Royal Canin Indoor',
            'photo_path' => 'cat-photos/miu.jpg',
        ])->assertCreated()
            ->assertJsonPath('user_id', $owner->id)
            ->assertJsonPath('name', 'Miu')
            ->assertJsonPath('birth_date', '2024-05-01')
            ->assertJsonPath('gender', 'female')
            ->assertJsonPath('current_weight_kg', '3.45')
            ->assertJsonPath('current_food', 'Royal Canin Indoor')
            ->assertJsonPath('photo_path', 'cat-photos/miu.jpg')
            ->json();

        $catModel = Cat::findOrFail($created['id']);
        $this->assertInstanceOf(Carbon::class, $catModel->birth_date);
        $this->assertSame($owner->id, $catModel->user->id);

        $this->getJson('/api/cats')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $created['id'])
            ->assertJsonPath('total', 1);

        $this->getJson("/api/cats/{$created['id']}")
            ->assertOk()
            ->assertJsonPath('name', 'Miu');

        $this->putJson("/api/cats/{$created['id']}", [
            'name' => 'Miu Mập',
            'gender' => 'unknown',
            'current_weight_kg' => 4.2,
            'current_food' => 'Hạt cá hồi',
        ])->assertOk()
            ->assertJsonPath('name', 'Miu Mập')
            ->assertJsonPath('gender', 'unknown')
            ->assertJsonPath('current_weight_kg', '4.20')
            ->assertJsonPath('current_food', 'Hạt cá hồi');

        $this->patchJson("/api/cats/{$created['id']}", [
            'current_weight_kg' => 4.35,
        ])->assertOk()
            ->assertJsonPath('name', 'Miu Mập')
            ->assertJsonPath('current_weight_kg', '4.35');

        $this->deleteJson("/api/cats/{$created['id']}")->assertNoContent();
        $this->assertSoftDeleted('cats', ['id' => $created['id']]);

        $this->getJson('/api/cats')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('total', 0);

        $this->getJson("/api/cats/{$created['id']}")->assertNotFound();
    }

    public function test_user_cannot_view_update_or_delete_other_users_cat(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $stranger = User::factory()->create(['role' => 'customer']);
        $cat = $owner->cats()->create(['name' => 'Mun']);

        Sanctum::actingAs($stranger);

        $this->getJson("/api/cats/{$cat->id}")->assertNotFound();
        $this->putJson("/api/cats/{$cat->id}", ['name' => 'Cướp'])->assertNotFound();
        $this->patchJson("/api/cats/{$cat->id}", ['name' => 'Cướp'])->assertNotFound();
        $this->deleteJson("/api/cats/{$cat->id}")->assertNotFound();

        $this->assertDatabaseHas('cats', ['id' => $cat->id, 'name' => 'Mun', 'deleted_at' => null]);
    }

    public function test_cat_validation_rejects_invalid_inputs(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $cat = $user->cats()->create(['name' => 'Béo']);
        Sanctum::actingAs($user);

        $this->postJson('/api/cats', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->postJson('/api/cats', ['name' => str_repeat('a', 101)])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->postJson('/api/cats', ['name' => 'Béo', 'birth_date' => now()->addDay()->toDateString()])->assertUnprocessable()->assertJsonValidationErrors(['birth_date']);
        $this->postJson('/api/cats', ['name' => 'Béo', 'current_weight_kg' => 0])->assertUnprocessable()->assertJsonValidationErrors(['current_weight_kg']);
        $this->postJson('/api/cats', ['name' => 'Béo', 'current_weight_kg' => -1.5])->assertUnprocessable()->assertJsonValidationErrors(['current_weight_kg']);
        $this->postJson('/api/cats', ['name' => 'Béo', 'current_weight_kg' => 50])->assertUnprocessable()->assertJsonValidationErrors(['current_weight_kg']);
        $this->postJson('/api/cats', ['name' => 'Béo', 'gender' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors(['gender']);
        $this->postJson('/api/cats', ['name' => 'Béo', 'current_food' => str_repeat('x', 256)])->assertUnprocessable()->assertJsonValidationErrors(['current_food']);
        $this->postJson('/api/cats', ['name' => 'Béo', 'photo_path' => str_repeat('p', 2049)])->assertUnprocessable()->assertJsonValidationErrors(['photo_path']);

        $this->patchJson("/api/cats/{$cat->id}", ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors(['name']);
    }
}
