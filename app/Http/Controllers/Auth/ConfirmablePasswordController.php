<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ConfirmablePasswordController extends Controller
{
    /**
     * Exibe a tela de confirmação de senha.
     */
    public function show(): Response
    {
        return Inertia::render('Auth/ConfirmPassword');
    }

    /**
     * Confirma a senha do usuário autenticado antes de acessar áreas sensíveis.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            [
                'password' => ['required', 'string'],
            ],
            [
                'password.required' => 'Informe sua senha para continuar.',
                'password.string' => 'A senha informada é inválida.',
            ],
            [
                'password' => 'senha',
            ],
        );

        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => (string) $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => ['A senha informada está incorreta.'],
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
