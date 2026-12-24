<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VolunteerLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_default_credentials_no_longer_create_accounts(): void
    {
        foreach (['volunteer', 'bendahara'] as $role) {
            $this->post('/login', ['email' => "{$role}@dotteens.com", 'password' => "{$role}123"])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_old_default_credentials_no_longer_approve_or_promote(): void
    {
        $user = \App\Models\User::factory()->create(['email' => 'bendahara@dotteens.com', 'role' => 'volunteer', 'status' => 'pending']);
        $this->post('/login', ['email' => $user->email, 'password' => 'bendahara123'])->assertSessionHasErrors('email');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'volunteer', 'status' => 'pending']);
    }

    public function test_volunteer_can_login(): void
    {
        $user = \App\Models\User::factory()->create(['password' => 'sandi-sendiri', 'role' => 'volunteer', 'status' => 'approved']);
        $this->post('/login', ['email' => $user->email, 'password' => 'sandi-sendiri'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_setup_volunteer_requires_login(): void
    {
        $this->get('/setup-volunteer')->assertRedirect('/login');
        $this->assertDatabaseMissing('users', ['email' => 'volunteer@dotteens.com']);
    }

    public function test_setup_routes_forbidden_for_non_super_admin(): void
    {
        $user = \App\Models\User::factory()->create(['role' => 'volunteer', 'status' => 'approved']);
        $this->actingAs($user)->get('/setup-bendahara')->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'bendahara@dotteens.com']);
    }

    public function test_super_admin_can_reset_volunteer_with_random_password(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'super_admin', 'status' => 'approved']);
        $response = $this->actingAs($admin)->get('/setup-volunteer');
        $response->assertOk()->assertDontSee('volunteer123');

        $volunteer = \App\Models\User::where('email', 'volunteer@dotteens.com')->first();
        $this->assertEquals('volunteer', $volunteer->role);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('volunteer123', $volunteer->password));
    }

    public function test_reset_admin_password_disabled_without_secret(): void
    {
        config(['app.reset_admin_secret' => null]);
        $this->get('/reset-admin-password?token=dot-emergency-reset-2026')->assertNotFound();
        $this->get('/reset-admin-password')->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'admin@dotsawangan.com']);
    }

    public function test_reset_admin_password_with_correct_secret(): void
    {
        config(['app.reset_admin_secret' => 'rahasia-panjang-123']);
        $this->get('/reset-admin-password?token=salah')->assertNotFound();
        $this->get('/reset-admin-password?token=rahasia-panjang-123')->assertOk()->assertDontSee('admin123');

        $admin = \App\Models\User::where('email', 'admin@dotsawangan.com')->first();
        $this->assertEquals('super_admin', $admin->role);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('admin123', $admin->password));
    }
}
