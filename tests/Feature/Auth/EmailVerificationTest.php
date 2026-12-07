<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Notifications\EmailVerificationCodeNotification;
use App\Services\EmailVerificationCodeService;
use App\Support\AppRoutes;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        $response = $this->actingAs($user)->get(AppRoutes::VERIFICATION_NOTICE);

        $response->assertStatus(200);
    }

    public function test_unverified_user_is_redirected_to_verification_notice_from_protected_routes(): void
    {
        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        $this->actingAs($user)
            ->get(AppRoutes::ROUTINES_INDEX)
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(AppRoutes::DASHBOARD)
            ->assertRedirect(route('verification.notice'));
    }

    public function test_email_can_be_verified_with_valid_six_digit_code(): void
    {
        Notification::fake();
        Event::fake([Verified::class]);

        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        $issued = app(EmailVerificationCodeService::class)->issueAndSend($user);

        $response = $this->actingAs($user)->post(AppRoutes::VERIFICATION_CODE_VERIFY, [
            'code' => $issued['code'],
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        Event::assertDispatched(Verified::class);

        $freshUser = $user->fresh();
        $this->assertTrue($freshUser->hasVerifiedEmail());
        $this->assertTrue($freshUser->is_verified);

        $record = EmailVerificationCode::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNotNull($record->used_at);

        $this->actingAs($freshUser)
            ->get(AppRoutes::ROUTINES_INDEX)
            ->assertStatus(200);
    }

    public function test_invalid_verification_code_increments_attempts_and_returns_portuguese_error(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        $issued = app(EmailVerificationCodeService::class)->issueAndSend($user);
        $wrongCode = $issued['code'] === '111111' ? '222222' : '111111';

        $response = $this->actingAs($user)
            ->from(AppRoutes::VERIFICATION_NOTICE)
            ->post(AppRoutes::VERIFICATION_CODE_VERIFY, [
                'code' => $wrongCode,
            ]);

        $response
            ->assertRedirect(AppRoutes::VERIFICATION_NOTICE)
            ->assertSessionHasErrors('code');

        $this->assertStringContainsString(
            'inválido',
            mb_strtolower((string) session('errors')->first('code'))
        );

        $record = EmailVerificationCode::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(1, $record->attempts);
        $this->assertNull($record->used_at);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($user->fresh()->is_verified);
    }

    public function test_expired_verification_code_is_rejected(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        $issued = app(EmailVerificationCodeService::class)->issueAndSend($user);

        EmailVerificationCode::query()
            ->where('user_id', $user->id)
            ->update(['expires_at' => now()->subMinute()]);

        $response = $this->actingAs($user)
            ->from(AppRoutes::VERIFICATION_NOTICE)
            ->post(AppRoutes::VERIFICATION_CODE_VERIFY, [
                'code' => $issued['code'],
            ]);

        $response
            ->assertRedirect(AppRoutes::VERIFICATION_NOTICE)
            ->assertSessionHasErrors('code');

        $this->assertStringContainsString(
            'expirou',
            mb_strtolower((string) session('errors')->first('code'))
        );
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_exceeding_max_attempts_blocks_code_verification(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        $service = app(EmailVerificationCodeService::class);
        $issued = $service->issueAndSend($user);
        $wrongCode = $issued['code'] === '111111' ? '222222' : '111111';
        $maxAttempts = $service->maxAttempts();

        for ($i = 0; $i < $maxAttempts; $i++) {
            $this->actingAs($user)
                ->from(AppRoutes::VERIFICATION_NOTICE)
                ->post(AppRoutes::VERIFICATION_CODE_VERIFY, [
                    'code' => $wrongCode,
                ])
                ->assertSessionHasErrors('code');
        }

        // Mesmo informando o código correto após estourar o limite, o acesso continua bloqueado
        $response = $this->actingAs($user)
            ->from(AppRoutes::VERIFICATION_NOTICE)
            ->post(AppRoutes::VERIFICATION_CODE_VERIFY, [
                'code' => $issued['code'],
            ]);

        $response
            ->assertRedirect(AppRoutes::VERIFICATION_NOTICE)
            ->assertSessionHasErrors('code');

        $this->assertStringContainsString(
            'limite',
            mb_strtolower((string) session('errors')->first('code'))
        );
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_resend_verification_code_enforces_cooldown_and_invalidates_previous_code(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        $service = app(EmailVerificationCodeService::class);
        $firstIssued = $service->issueAndSend($user);
        $firstRecord = EmailVerificationCode::query()->where('user_id', $user->id)->firstOrFail();

        // Tentativa imediata deve respeitar o cooldown
        $blockedResponse = $this->actingAs($user)
            ->from(AppRoutes::VERIFICATION_NOTICE)
            ->post(AppRoutes::VERIFICATION_SEND);

        $blockedResponse
            ->assertRedirect(AppRoutes::VERIFICATION_NOTICE)
            ->assertSessionHas('error');

        $this->assertStringContainsString('Aguarde', (string) session('error'));
        $this->assertDatabaseCount('email_verification_codes', 1);

        // Após o cooldown, reenvio deve invalidar o código anterior e emitir um novo
        $this->travel($service->resendCooldownSeconds() + 2)->seconds();

        $resentResponse = $this->actingAs($user)
            ->from(AppRoutes::VERIFICATION_NOTICE)
            ->post(AppRoutes::VERIFICATION_SEND);

        $resentResponse
            ->assertRedirect(AppRoutes::VERIFICATION_NOTICE)
            ->assertSessionHas('status', 'verification-code-sent');

        $this->assertNotNull($firstRecord->fresh()->used_at);
        $this->assertDatabaseCount('email_verification_codes', 2);

        $sentNotifications = Notification::sent($user, EmailVerificationCodeNotification::class);
        $this->assertCount(2, $sentNotifications);

        /** @var EmailVerificationCodeNotification $latestNotification */
        $latestNotification = $sentNotifications->last();
        $latestCode = $latestNotification->code;

        $this->assertNotEmpty($latestCode);

        // Código anterior já não funciona quando diferente do novo
        if ($firstIssued['code'] !== $latestCode) {
            $this->actingAs($user)
                ->from(AppRoutes::VERIFICATION_NOTICE)
                ->post(AppRoutes::VERIFICATION_CODE_VERIFY, [
                    'code' => $firstIssued['code'],
                ])
                ->assertSessionHasErrors('code');
        }

        // Novo código valida com sucesso
        $this->actingAs($user)
            ->post(AppRoutes::VERIFICATION_CODE_VERIFY, [
                'code' => $latestCode,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertTrue($user->fresh()->is_verified);
    }

    public function test_email_can_be_verified_via_signed_link(): void
    {
        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertTrue($user->fresh()->is_verified);
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create([
            'role' => UserRole::USER,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($user->fresh()->is_verified);
    }
}
