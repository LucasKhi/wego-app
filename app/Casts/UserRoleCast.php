<?php

namespace App\Casts;

use App\Enums\UserRole;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Cast resiliente para o papel RBAC do usuário.
 *
 * Converte valores legados ou em caixa baixa ('admin', 'driver', 'passenger', 'both', 'client', null)
 * sem lançar ValueError na leitura e persiste sempre 'ADMIN' ou 'USER' na gravação.
 *
 * @implements CastsAttributes<UserRole, UserRole|string|null>
 */
class UserRoleCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): UserRole
    {
        return UserRole::fromLegacy(
            $value instanceof UserRole || is_string($value) || $value === null ? $value : (string) $value
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return UserRole::fromLegacy(
            $value instanceof UserRole || is_string($value) || $value === null ? $value : (string) $value
        )->value;
    }
}
