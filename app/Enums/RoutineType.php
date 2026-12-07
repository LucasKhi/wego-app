<?php

namespace App\Enums;

enum RoutineType: string
{
    case DRIVER = 'driver';
    case PASSENGER = 'passenger';

    public function label(): string
    {
        return match ($this) {
            self::DRIVER => 'Ofereço carona',
            self::PASSENGER => 'Procuro carona',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::DRIVER => 'Motorista',
            self::PASSENGER => 'Passageiro',
        };
    }

    public function opposite(): self
    {
        return match ($this) {
            self::DRIVER => self::PASSENGER,
            self::PASSENGER => self::DRIVER,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
