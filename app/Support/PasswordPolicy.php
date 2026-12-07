<?php

namespace App\Support;

use App\Rules\StrongPassword;

final class PasswordPolicy
{
    public const MIN_LENGTH = StrongPassword::MIN_LENGTH;

    /**
     * Regras padrão de validação para senha forte.
     *
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return ['required', 'string', new StrongPassword()];
    }

    /**
     * Regras de validação para senha forte com confirmação obrigatória.
     *
     * @return list<mixed>
     */
    public static function confirmedRules(): array
    {
        return ['required', 'string', 'confirmed', new StrongPassword()];
    }

    /**
     * Mensagens padrão em PT-BR para validação de senha.
     *
     * @return array<string, string>
     */
    public static function messages(string $field = 'password'): array
    {
        return [
            "{$field}.required" => 'Informe uma senha.',
            "{$field}.string" => 'A senha informada é inválida.',
            "{$field}.confirmed" => 'A confirmação de senha não confere.',
        ];
    }
}
