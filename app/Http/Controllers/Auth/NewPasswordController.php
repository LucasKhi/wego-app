<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PasswordPolicy;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    /**
     * Exibe a tela de redefinição de senha.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]);
    }

    /**
     * Processa a redefinição de senha aplicando a política de senha forte.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $request->validate(
            [
                'token' => ['required', 'string'],
                'email' => ['required', 'email'],
                'password' => PasswordPolicy::confirmedRules(),
            ],
            [
                'token.required' => 'O token de redefinição de senha é obrigatório.',
                'email.required' => 'Informe seu endereço de e-mail.',
                'email.email' => 'Informe um endereço de e-mail válido.',
                ...PasswordPolicy::messages(),
            ],
            [
                'email' => 'e-mail',
                'password' => 'nova senha',
                'password_confirmation' => 'confirmação de senha',
            ],
        );

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request): void {
                $user->forceFill([
                    'password' => Hash::make((string) $request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Sua senha foi redefinida com sucesso! Agora você já pode entrar.');
        }

        throw ValidationException::withMessages([
            'email' => [$this->translateResetError($status)],
        ]);
    }

    private function translateResetError(string $status): string
    {
        return match ($status) {
            Password::INVALID_TOKEN => 'Este link de redefinição de senha é inválido ou já expirou. Solicite um novo link.',
            Password::INVALID_USER => 'Não encontramos nenhuma conta cadastrada com este endereço de e-mail.',
            Password::RESET_THROTTLED => 'Aguarde alguns instantes antes de tentar novamente.',
            default => 'Não foi possível redefinir sua senha. Solicite um novo link e tente novamente.',
        };
    }
}
