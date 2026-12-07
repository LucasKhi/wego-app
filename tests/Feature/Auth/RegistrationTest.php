<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Notifications\EmailVerificationCodeNotification;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(AppRoutes::REGISTER);

        $response->assertStatus(200);
    }

    public function test_registration_rejects_weak_passwords_with_portuguese_messages(): void
    {
        Notification::fake();

        $cases = [
            'curta' => ['Aa1!a', 'pelo menos 8 caracteres'],
            'sem-maiuscula' => ['wego@2026!', 'letra maiúscula'],
            'sem-minuscula' => ['WEGO@2026!', 'letra minúscula'],
            'sem-numero' => ['WeGo@Test!', 'número'],
            'sem-especial' => ['WeGo20261', 'caractere especial'],
        ];

        foreach ($cases as $label => [$weakPassword, $expectedFragment]) {
            $response = $this->from(AppRoutes::REGISTER)->post(AppRoutes::REGISTER, [
                'name' => 'Usuário Teste',
                'email' => "fraca-{$label}@wego.test",
                'password' => $weakPassword,
                'password_confirmation' => $weakPassword,
            ]);

            $response->assertRedirect(AppRoutes::REGISTER);
            $response->assertSessionHasErrors('password');

            $errorMessage = (string) session('errors')->first('password');
            $this->assertStringContainsString(
                $expectedFragment,
                $errorMessage,
                "Falha no caso '{$label}': mensagem recebida '{$errorMessage}'."
            );
        }

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_new_users_can_register_with_strong_password_and_start_two_step_verification(): void
    {
        Notification::fake();

        $response = $this->post(AppRoutes::REGISTER, [
            'name' => 'Maria Silva',
            'email' => 'maria@wego.test',
            'password' => 'WeGo@2026!',
            'password_confirmation' => 'WeGo@2026!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));

        $user = User::query()->where('email', 'maria@wego.test')->firstOrFail();

        $this->assertNull($user->email_verified_at);
        $this->assertFalse($user->is_verified);
        $this->assertSame(UserRole::USER, $user->role);

        $codeRecord = EmailVerificationCode::query()
            ->where('user_id', $user->id)
            ->first();

        $this->assertNotNull($codeRecord);
        $this->assertNull($codeRecord->used_at);
        $this->assertSame(0, $codeRecord->attempts);
        $this->assertTrue($codeRecord->expires_at->isFuture());

        Notification::assertSentTo($user, EmailVerificationCodeNotification::class);
        Notification::assertCount(1);
    }
}
