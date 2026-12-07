<?php

namespace App\Enums;

enum MatchRequestStatus: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pendente',
            self::ACCEPTED => 'Aceita',
            self::REJECTED => 'Recusada',
            self::CANCELLED => 'Cancelada',
        };
    }

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::REJECTED, self::CANCELLED], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
