<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\AppRoutes;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get(AppRoutes::PASSWORD_REQUEST);

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $this->post(AppRoutes::PASSWORD_EMAIL, ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $this->post(AppRoutes::PASSWORD_EMAIL, ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get(route('password.reset', ['token' => $notification->token]));

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_reset_rejects_weak_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $this->post(AppRoutes::PASSWORD_EMAIL, ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post(AppRoutes::PASSWORD_STORE, [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'fraca123',
                'password_confirmation' => 'fraca123',
            ]);

            $response->assertSessionHasErrors('password');
            $this->assertStringContainsString(
                'letra maiúscula',
                (string) session('errors')->first('password')
            );
            $this->assertTrue(Hash::check('WeGo@2026!', $user->fresh()->password));

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token_and_strong_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $this->post(AppRoutes::PASSWORD_EMAIL, ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post(AppRoutes::PASSWORD_STORE, [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'NovaSenha@2026!',
                'password_confirmation' => 'NovaSenha@2026!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            $this->assertTrue(Hash::check('NovaSenha@2026!', $user->fresh()->password));

            return true;
        });
    }
}
