<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    private array $form = ['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'rahasia1', 'role' => 'div_musik'];

    public function test_pages_open_and_stay_out_of_google(): void
    {
        $this->get('/login')->assertOk()->assertSee('Ingat saya')->assertSee('noindex');
        $this->get('/register')->assertOk()->assertSee('Pilih dulu')->assertSee('noindex');
    }

    public function test_new_account_waits_for_approval(): void
    {
        User::factory()->create();
        $this->post('/register', $this->form)->assertRedirect('/login');
        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'role' => 'div_musik', 'status' => 'pending']);
        $this->get('/login')->assertSee('Tunggu disetujui Super Admin');

        $this->from('/login')->post('/login', ['email' => 'budi@example.com', 'password' => 'rahasia1'])->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/login')->assertSee('belum disetujui')->assertSee('budi@example.com');
    }

    public function test_register_errors_are_shown_and_input_kept(): void
    {
        $this->from('/register')->post('/register', ['password' => '123', 'role' => 'raja'] + $this->form)->assertRedirect('/register');
        $this->get('/register')->assertSee('Password minimal 6 karakter.')->assertSee('Pilih kamu melayani di mana.')->assertSee('budi@example.com')->assertDontSee('value="123"', false);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_remember_me_can_be_switched_off(): void
    {
        $user = User::factory()->create(['password' => 'rahasia1', 'role' => 'volunteer', 'status' => 'approved']);
        $cookie = auth()->guard()->getRecallerName();
        $login = ['email' => $user->email, 'password' => 'rahasia1'];
        $this->post('/login', $login + ['remember' => '0'])->assertRedirect('/admin/dashboard')->assertCookieMissing($cookie);
        auth()->logout();
        $this->post('/login', $login + ['remember' => '1'])->assertCookie($cookie);
    }
}
