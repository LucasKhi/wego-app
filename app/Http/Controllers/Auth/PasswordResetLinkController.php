<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * Exibe a tela de recuperação de senha.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    /**
     * Envia o link de redefinição de senha para o e-mail informado.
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
                'email' => ['required', 'email'],
            ],
            [
                'email.required' => 'Informe seu endereço de e-mail.',
                'email.email' => 'Informe um endereço de e-mail válido.',
            ],
            [
                'email' => 'e-mail',
            ],
        );

        $status = Password::sendResetLink(
            $request->only('email'),
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with(
                'status',
                'Enviamos o link de redefinição de senha para o seu e-mail. Verifique também a caixa de spam.',
            );
        }

        throw ValidationException::withMessages([
            'email' => [$this->translateLinkError($status)],
        ]);
    }

    private function translateLinkError(string $status): string
    {
        return match ($status) {
            Password::INVALID_USER => 'Não encontramos nenhuma conta cadastrada com este endereço de e-mail.',
            Password::RESET_THROTTLED => 'Aguarde alguns instantes antes de solicitar um novo link de recuperação.',
            default => 'Não foi possível enviar o link de recuperação de senha. Tente novamente em instantes.',
        };
    }
}
