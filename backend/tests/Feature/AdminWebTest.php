<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_admins_can_sign_in_to_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
        foreach (['staff', 'shop', 'customer'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
                ->assertSessionHasErrors('email');
        }

        $admin = User::factory()->create(['role' => 'admin']);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->get('/admin/users')->assertOk();
        $admin->forceFill(['status' => 'banned'])->save();
        $this->app['auth']->forgetGuards();
        $this->get('/admin')->assertForbidden();
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('web');
    }
}
