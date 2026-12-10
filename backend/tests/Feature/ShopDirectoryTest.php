<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_moderation_and_account_ban(): void
    {
        $owner = $this->postJson('/api/register', [
            'name' => 'Owner', 'email' => 'owner@example.test', 'role' => 'shop',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
        ])->assertCreated()->json();
        $headers = ['Authorization' => 'Bearer '.$owner['token']];
        $shop = $this->postJson('/api/shops', [
            'name' => 'Shop Mèo', 'address' => 'Quận 1', 'latitude' => 10.77, 'longitude' => 106.69,
        ], $headers)->assertCreated()->assertJsonPath('status', 'pending')->json();

        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->postJson('/api/admin/shops/'.$shop['id'].'/approve', [], $headers)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')->get('/admin/shops')->assertOk()->assertSee('Shop Mèo');
        $this->post('/admin/shops/'.$shop['id'].'/approve')->assertRedirect('/admin/shops');
        $this->assertDatabaseHas('shops', ['id' => $shop['id'], 'status' => 'approved']);
        $this->post('/admin/users/'.$owner['user']['id'].'/ban')->assertRedirect('/admin/users');
        $this->assertDatabaseHas('users', ['id' => $owner['user']['id'], 'status' => 'banned']);
    }
}
