<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(AppRoutes::LOGIN);

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $response = $this->post(AppRoutes::LOGIN, [
            'email' => $user->email,
            'password' => 'WeGo@2026!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $response = $this->post(AppRoutes::LOGIN, [
            'email' => $user->email,
            'password' => 'SenhaErrada@2026!',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            'email' => 'E-mail ou senha incorretos.',
        ]);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $response = $this->actingAs($user)->post(AppRoutes::LOGOUT);

        $this->assertGuest();
        $response->assertRedirect(AppRoutes::WELCOME);
    }
}
