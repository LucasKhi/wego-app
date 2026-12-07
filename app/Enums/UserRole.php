<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case USER = 'USER';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrador',
            self::USER => 'Usuário',
        };
    }

    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    public function canDrive(): bool
    {
        return true;
    }

    public function canRide(): bool
    {
        return true;
    }

    public static function fromLegacy(self|string|null $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        $normalized = strtoupper(trim((string) $value));

        return $normalized === self::ADMIN->value ? self::ADMIN : self::USER;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
