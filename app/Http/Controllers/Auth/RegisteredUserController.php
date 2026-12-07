<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationCodeService;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Exibe a tela de cadastro.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Processa a criação da conta e inicia a verificação de e-mail em 2 etapas.
     *
     * @throws ValidationException
     */
    public function store(Request $request, EmailVerificationCodeService $verificationService): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
                'password' => PasswordPolicy::confirmedRules(),
            ],
            [
                'name.required' => 'Informe seu nome completo.',
                'name.string' => 'O nome informado é inválido.',
                'name.max' => 'O nome não pode ultrapassar 255 caracteres.',
                'email.required' => 'Informe seu endereço de e-mail.',
                'email.email' => 'Informe um endereço de e-mail válido.',
                'email.max' => 'O e-mail não pode ultrapassar 255 caracteres.',
                'email.unique' => 'Já existe uma conta cadastrada com este e-mail.',
                ...PasswordPolicy::messages(),
            ],
            [
                'name' => 'nome',
                'email' => 'e-mail',
                'password' => 'senha',
                'password_confirmation' => 'confirmação de senha',
            ],
        );

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_verified' => false,
        ]);

        // Garante que a conta permaneça pendente de verificação até validar o código de 6 dígitos.
        if ($user->email_verified_at !== null) {
            $user->forceFill(['email_verified_at' => null])->save();
        }

        $verificationService->issueAndSend($user);

        Auth::login($user);

        return redirect(route('verification.notice', absolute: false))
            ->with('success', 'Conta criada! Enviamos um código de 6 dígitos para o seu e-mail para concluir o cadastro.');
    }
}
