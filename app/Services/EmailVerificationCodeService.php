<?php

namespace App\Services;

use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Notifications\EmailVerificationCodeNotification;
use Carbon\CarbonInterface;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class EmailVerificationCodeService
{
    public const DEV_SESSION_KEY = 'dev_verification_code';

    /**
     * Invalida códigos anteriores do usuário, gera um novo código de 6 dígitos,
     * persiste seu hash no banco e dispara a notificação por e-mail.
     *
     * @return array{code: string, expires_at: CarbonInterface, cooldown_seconds: int}
     */
    public function issueAndSend(User $user): array
    {
        $ttlMinutes = $this->ttlMinutes();
        $cooldownSeconds = $this->resendCooldownSeconds();
        $plainCode = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes($ttlMinutes);

        DB::transaction(function () use ($user, $plainCode, $expiresAt): void {
            EmailVerificationCode::query()
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            EmailVerificationCode::query()->create([
                'user_id' => $user->id,
                'code_hash' => Hash::make($plainCode),
                'expires_at' => $expiresAt,
                'attempts' => 0,
                'used_at' => null,
            ]);
        });

        $user->notify(new EmailVerificationCodeNotification($plainCode, $expiresAt, $ttlMinutes));

        if (config('mail.default') === 'log' || app()->environment('local')) {
            Log::info('[WeGo Auth] Código de verificação de e-mail', [
                'email' => $user->email,
                'code' => $plainCode,
                'expires_at' => $expiresAt->toIso8601String(),
            ]);
        }

        if ($this->shouldExposeDevCode() && app()->bound('request') && request()->hasSession()) {
            request()->session()->put(self::DEV_SESSION_KEY, $plainCode);
        }

        return [
            'code' => $plainCode,
            'expires_at' => $expiresAt,
            'cooldown_seconds' => $cooldownSeconds,
        ];
    }

    /**
     * Valida o código informado pelo usuário e conclui a verificação de e-mail.
     *
     * @return array{verified: bool, reason: string, message: string}
     */
    public function verify(User $user, string $code): array
    {
        $normalizedCode = preg_replace('/\D+/', '', trim($code)) ?? '';

        if (strlen($normalizedCode) !== 6) {
            return [
                'verified' => false,
                'reason' => 'invalid_format',
                'message' => 'Informe um código de verificação válido com 6 dígitos numéricos.',
            ];
        }

        $record = $this->latestActiveCode($user);

        if ($record === null) {
            return [
                'verified' => false,
                'reason' => 'not_found',
                'message' => 'Nenhum código de verificação ativo foi encontrado. Solicite o reenvio de um novo código.',
            ];
        }

        if ($record->isExpired()) {
            return [
                'verified' => false,
                'reason' => 'expired',
                'message' => 'Este código de verificação expirou. Solicite um novo código para continuar.',
            ];
        }

        $maxAttempts = $this->maxAttempts();

        if ($record->attempts >= $maxAttempts) {
            return [
                'verified' => false,
                'reason' => 'max_attempts',
                'message' => 'Limite de tentativas excedido para este código. Solicite o reenvio de um novo código.',
            ];
        }

        if (! Hash::check($normalizedCode, $record->code_hash)) {
            $record->increment('attempts');
            $remaining = max(0, $maxAttempts - $record->attempts);

            if ($remaining === 0) {
                return [
                    'verified' => false,
                    'reason' => 'max_attempts',
                    'message' => 'Código incorreto. Você atingiu o limite máximo de tentativas; solicite o reenvio de um novo código.',
                ];
            }

            $attemptWord = $remaining === 1 ? 'tentativa restante' : 'tentativas restantes';

            return [
                'verified' => false,
                'reason' => 'invalid_code',
                'message' => "Código de verificação inválido. Você tem {$remaining} {$attemptWord}.",
            ];
        }

        DB::transaction(function () use ($record, $user): void {
            $record->forceFill(['used_at' => now()])->save();

            $user->forceFill([
                'email_verified_at' => now(),
                'is_verified' => true,
            ])->save();
        });

        if (app()->bound('request') && request()->hasSession()) {
            request()->session()->forget(self::DEV_SESSION_KEY);
        }

        event(new Verified($user));

        return [
            'verified' => true,
            'reason' => 'verified',
            'message' => 'E-mail verificado com sucesso! Bem-vindo(a) ao WeGo.',
        ];
    }

    /**
     * Verifica se o usuário já pode solicitar o reenvio de um novo código (cooldown).
     *
     * @return array{allowed: bool, retry_after_seconds: int}
     */
    public function canResend(User $user): array
    {
        $cooldownSeconds = $this->resendCooldownSeconds();

        $latest = EmailVerificationCode::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        if ($latest === null || $latest->created_at === null) {
            return [
                'allowed' => true,
                'retry_after_seconds' => 0,
            ];
        }

        $elapsedSeconds = (int) floor($latest->created_at->diffInSeconds(now(), false));

        if ($elapsedSeconds >= $cooldownSeconds) {
            return [
                'allowed' => true,
                'retry_after_seconds' => 0,
            ];
        }

        return [
            'allowed' => false,
            'retry_after_seconds' => max(1, $cooldownSeconds - $elapsedSeconds),
        ];
    }

    public function latestActiveCode(User $user): ?EmailVerificationCode
    {
        return EmailVerificationCode::query()
            ->where('user_id', $user->id)
            ->unused()
            ->latest('id')
            ->first();
    }

    public function ttlMinutes(): int
    {
        return max(1, (int) config('wego.auth.verification_code_ttl_minutes', 15));
    }

    public function maxAttempts(): int
    {
        return max(1, (int) config('wego.auth.verification_code_max_attempts', 5));
    }

    public function resendCooldownSeconds(): int
    {
        return max(1, (int) config('wego.auth.verification_resend_cooldown_seconds', 60));
    }

    public function shouldExposeDevCode(): bool
    {
        return app()->environment('local') && (bool) config('app.debug');
    }
}
