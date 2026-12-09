<?php

namespace App\Enums;

enum UserGender: string
{
    case FEMALE = 'female';
    case MALE = 'male';
    case NON_BINARY = 'non_binary';
    case PREFER_NOT_TO_SAY = 'prefer_not_to_say';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FEMALE => 'Feminino',
            self::MALE => 'Masculino',
            self::NON_BINARY => 'Não-binário',
            self::PREFER_NOT_TO_SAY => 'Prefiro não informar',
            self::OTHER => 'Outro',
        };
    }

    public function canUseWomenOnlyFilter(): bool
    {
        return $this !== self::MALE;
    }

    public function isFemale(): bool
    {
        return $this === self::FEMALE;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $gender): array => [
                'value' => $gender->value,
                'label' => $gender->label(),
            ],
            self::cases()
        );
    }
}
