<?php

namespace App\Enums;

enum DayOfWeek: string
{
    case MONDAY = 'mon';
    case TUESDAY = 'tue';
    case WEDNESDAY = 'wed';
    case THURSDAY = 'thu';
    case FRIDAY = 'fri';
    case SATURDAY = 'sat';
    case SUNDAY = 'sun';

    public function label(): string
    {
        return match ($this) {
            self::MONDAY => 'Segunda-feira',
            self::TUESDAY => 'Terça-feira',
            self::WEDNESDAY => 'Quarta-feira',
            self::THURSDAY => 'Quinta-feira',
            self::FRIDAY => 'Sexta-feira',
            self::SATURDAY => 'Sábado',
            self::SUNDAY => 'Domingo',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::MONDAY => 'Seg',
            self::TUESDAY => 'Ter',
            self::WEDNESDAY => 'Qua',
            self::THURSDAY => 'Qui',
            self::FRIDAY => 'Sex',
            self::SATURDAY => 'Sáb',
            self::SUNDAY => 'Dom',
        };
    }

    /**
     * ISO-8601 numeric representation of the day of the week (1 = Monday .. 7 = Sunday).
     */
    public function isoDay(): int
    {
        return match ($this) {
            self::MONDAY => 1,
            self::TUESDAY => 2,
            self::WEDNESDAY => 3,
            self::THURSDAY => 4,
            self::FRIDAY => 5,
            self::SATURDAY => 6,
            self::SUNDAY => 7,
        };
    }

    public static function fromIsoDay(int $isoDay): self
    {
        return match ($isoDay) {
            1 => self::MONDAY,
            2 => self::TUESDAY,
            3 => self::WEDNESDAY,
            4 => self::THURSDAY,
            5 => self::FRIDAY,
            6 => self::SATURDAY,
            7 => self::SUNDAY,
            default => throw new \InvalidArgumentException("Invalid ISO day of week: {$isoDay}"),
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<array{value: string, label: string, short: string, iso: int}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $day): array => [
                'value' => $day->value,
                'label' => $day->label(),
                'short' => $day->shortLabel(),
                'iso' => $day->isoDay(),
            ],
            self::cases()
        );
    }
}
