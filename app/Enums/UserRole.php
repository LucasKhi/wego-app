<?php

namespace App\Enums;

enum UserRole: string
{
    case DRIVER = 'driver';
    case PASSENGER = 'passenger';
    case BOTH = 'both';

    public function label(): string
    {
        return match ($this) {
            self::DRIVER => 'Motorista',
            self::PASSENGER => 'Passageiro',
            self::BOTH => 'Motorista e Passageiro',
        };
    }

    public function canDrive(): bool
    {
        return $this === self::DRIVER || $this === self::BOTH;
    }

    public function canRide(): bool
    {
        return $this === self::PASSENGER || $this === self::BOTH;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
