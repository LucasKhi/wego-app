<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated_with_strong_password(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(AppRoutes::PROFILE_EDIT)
            ->put(AppRoutes::PASSWORD_UPDATE, [
                'current_password' => 'WeGo@2026!',
                'password' => 'NovaSenha@2026!',
                'password_confirmation' => 'NovaSenha@2026!',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(AppRoutes::PROFILE_EDIT);

        $this->assertTrue(Hash::check('NovaSenha@2026!', $user->refresh()->password));
    }

    public function test_password_update_rejects_weak_password(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(AppRoutes::PROFILE_EDIT)
            ->put(AppRoutes::PASSWORD_UPDATE, [
                'current_password' => 'WeGo@2026!',
                'password' => 'senhafraca',
                'password_confirmation' => 'senhafraca',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(AppRoutes::PROFILE_EDIT);

        $this->assertStringContainsString(
            'letra maiúscula',
            (string) session('errors')->first('password')
        );
        $this->assertTrue(Hash::check('WeGo@2026!', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(AppRoutes::PROFILE_EDIT)
            ->put(AppRoutes::PASSWORD_UPDATE, [
                'current_password' => 'SenhaErrada@2026!',
                'password' => 'NovaSenha@2026!',
                'password_confirmation' => 'NovaSenha@2026!',
            ]);

        $response
            ->assertSessionHasErrors([
                'current_password' => 'A senha atual informada está incorreta.',
            ])
            ->assertRedirect(AppRoutes::PROFILE_EDIT);
    }
}
