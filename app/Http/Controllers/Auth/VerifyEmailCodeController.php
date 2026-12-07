<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerifyEmailCodeController extends Controller
{
    /**
     * Valida o código de 6 dígitos enviado por e-mail e conclui a verificação da conta.
     *
     * @throws ValidationException
     */
    public function __invoke(Request $request, EmailVerificationCodeService $verificationService): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()
                ->intended(route('dashboard', absolute: false))
                ->with('success', 'Seu e-mail já foi verificado.');
        }

        $normalizedCode = preg_replace('/\s+/', '', (string) $request->input('code', '')) ?? '';
        $request->merge(['code' => $normalizedCode]);

        $validated = $request->validate(
            [
                'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            ],
            [
                'code.required' => 'Informe o código de verificação de 6 dígitos.',
                'code.string' => 'O código de verificação informado é inválido.',
                'code.regex' => 'O código de verificação deve conter exatamente 6 números.',
            ],
            [
                'code' => 'código de verificação',
            ],
        );

        $result = $verificationService->verify($user, $validated['code']);

        if (! $result['verified']) {
            throw ValidationException::withMessages([
                'code' => [$result['message']],
            ]);
        }

        return redirect()
            ->intended(route('dashboard', absolute: false))
            ->with('success', $result['message']);
    }
}
