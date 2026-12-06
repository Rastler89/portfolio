<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PanelAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/panel')->assertRedirect('/panel/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/panel/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Panel/Auth/Login'));
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'una-clave-muy-larga']);

        $this->post('/panel/login', ['email' => $user->email, 'password' => 'una-clave-muy-larga'])
            ->assertRedirect('/panel');
        $this->assertAuthenticatedAs($user);

        $this->get('/panel')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Dashboard')
                ->where('auth.user.email', $user->email)
                ->where('stats.projects', 1));

        $this->post('/panel/logout')->assertRedirect('/panel/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->from('/panel/login')
            ->post('/panel/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertRedirect('/panel/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $_) {
            $this->post('/panel/login', ['email' => $user->email, 'password' => 'incorrecta']);
        }

        $this->post('/panel/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Demasiados intentos', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_logged_in_users_skip_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/panel/login')->assertRedirect('/panel');
    }

    public function test_panel_user_command_creates_a_user(): void
    {
        $this->artisan('rastler:user', ['email' => 'dani@example.com', '--name' => 'Dani'])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'una-clave-muy-larga')
            ->expectsQuestion('Repite la contraseña', 'una-clave-muy-larga')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'dani@example.com', 'name' => 'Dani']);
    }
}
