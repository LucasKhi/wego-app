<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    public const MIN_LENGTH = 8;

    /**
     * Valida a política de senha forte do WeGo:
     * - Mínimo de 8 caracteres
     * - Pelo menos 1 letra maiúscula (A-Z)
     * - Pelo menos 1 letra minúscula (a-z)
     * - Pelo menos 1 número (0-9)
     * - Pelo menos 1 caractere especial (ex.: !@#$%^&*)
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('A senha informada deve ser um texto válido.');

            return;
        }

        $missing = self::missingRequirements($value);

        if ($missing !== []) {
            $fail('A senha deve conter '.self::formatList($missing).'.');
        }
    }

    /**
     * Retorna os requisitos de segurança ainda não atendidos pela senha.
     *
     * @return list<string>
     */
    public static function missingRequirements(string $password): array
    {
        $missing = [];

        if (mb_strlen($password) < self::MIN_LENGTH) {
            $missing[] = 'pelo menos '.self::MIN_LENGTH.' caracteres';
        }

        if (! preg_match('/[A-Z]/', $password)) {
            $missing[] = 'pelo menos 1 letra maiúscula (A-Z)';
        }

        if (! preg_match('/[a-z]/', $password)) {
            $missing[] = 'pelo menos 1 letra minúscula (a-z)';
        }

        if (! preg_match('/[0-9]/', $password)) {
            $missing[] = 'pelo menos 1 número (0-9)';
        }

        if (! preg_match('/[^A-Za-z0-9\s]/u', $password)) {
            $missing[] = 'pelo menos 1 caractere especial (ex.: !@#$%&*)';
        }

        return $missing;
    }

    /**
     * @param  list<string>  $items
     */
    private static function formatList(array $items): string
    {
        $count = count($items);

        if ($count === 1) {
            return $items[0];
        }

        $last = array_pop($items);

        return implode(', ', $items).' e '.$last;
    }
}
