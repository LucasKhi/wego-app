<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Reenvia um novo código de verificação de 6 dígitos respeitando o cooldown configurado.
     */
    public function store(Request $request, EmailVerificationCodeService $verificationService): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $resendState = $verificationService->canResend($user);

        if (! $resendState['allowed']) {
            $seconds = $resendState['retry_after_seconds'];
            $unit = $seconds === 1 ? 'segundo' : 'segundos';

            return back()->with(
                'error',
                "Aguarde {$seconds} {$unit} antes de solicitar um novo código de verificação.",
            );
        }

        $verificationService->issueAndSend($user);

        return back()
            ->with('status', 'verification-code-sent')
            ->with('success', 'Enviamos um novo código de verificação de 6 dígitos para o seu e-mail.');
    }
}
