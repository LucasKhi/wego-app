<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    /**
     * Atualiza a senha do usuário autenticado exigindo a política de senha forte.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'current_password' => ['required', 'current_password'],
                'password' => PasswordPolicy::confirmedRules(),
            ],
            [
                'current_password.required' => 'Informe sua senha atual.',
                'current_password.current_password' => 'A senha atual informada está incorreta.',
                ...PasswordPolicy::messages(),
            ],
            [
                'current_password' => 'senha atual',
                'password' => 'nova senha',
                'password_confirmation' => 'confirmação de senha',
            ],
        );

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Senha atualizada com sucesso!');
    }
}
