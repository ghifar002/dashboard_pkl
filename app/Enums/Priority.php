<?php

namespace App\Enums;

enum Priority: string
{
    case Tinggi = 'tinggi';
    case Sedang = 'sedang';
    case Rendah = 'rendah';

    public function label(): string
    {
        return match ($this) {
            self::Tinggi => 'Tinggi',
            self::Sedang => 'Sedang',
            self::Rendah => 'Rendah',
        };
    }

    /** Makin besar makin penting. */
    public function rank(): int
    {
        return match ($this) {
            self::Tinggi => 3,
            self::Sedang => 2,
            self::Rendah => 1,
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Tinggi => 'bg-error text-on-error',
            self::Sedang => 'bg-warning-container text-on-warning-container',
            self::Rendah => 'bg-primary-container text-on-primary-container',
        };
    }

    /** @return array<string, string> value => label, untuk dropdown */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
