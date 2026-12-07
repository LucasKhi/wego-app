<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationCodeService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Marca o e-mail do usuário autenticado como verificado (via link assinado).
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            if (! $user->is_verified) {
                $user->forceFill(['is_verified' => true])->save();
            }

            return redirect()
                ->intended(route('dashboard', absolute: false).'?verified=1')
                ->with('success', 'Seu e-mail já foi verificado.');
        }

        if ($user->markEmailAsVerified()) {
            $user->forceFill(['is_verified' => true])->save();

            if ($request->hasSession()) {
                $request->session()->forget(EmailVerificationCodeService::DEV_SESSION_KEY);
            }

            event(new Verified($user));
        }

        return redirect()
            ->intended(route('dashboard', absolute: false).'?verified=1')
            ->with('success', 'E-mail verificado com sucesso! Bem-vindo(a) ao WeGo.');
    }
}
