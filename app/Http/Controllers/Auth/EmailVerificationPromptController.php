<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    /**
     * Exibe a tela de verificação de e-mail por código de 6 dígitos.
     */
    public function __invoke(Request $request, EmailVerificationCodeService $verificationService): RedirectResponse|Response
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $activeCode = $verificationService->latestActiveCode($user);
        $resendState = $verificationService->canResend($user);

        return Inertia::render('Auth/VerifyEmail', [
            'email' => $user->email,
            'expiresAt' => $activeCode?->expires_at?->toIso8601String(),
            'cooldownSeconds' => $resendState['retry_after_seconds'],
            'status' => session('status'),
            'devVerificationCode' => $verificationService->shouldExposeDevCode()
                ? session(EmailVerificationCodeService::DEV_SESSION_KEY)
                : null,
        ]);
    }
}
