<?php

namespace App\Enums;

/**
 * Alur: baru -> dikerjakan -> menunggu_review -> (revisi -> dikerjakan ->) selesai
 */
enum VideoStatus: string
{
    case Baru = 'baru';
    case Dikerjakan = 'dikerjakan';
    case MenungguReview = 'menunggu_review';
    case Revisi = 'revisi';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Belum dikerjakan',
            self::Dikerjakan => 'Dikerjakan',
            self::MenungguReview => 'Menunggu Review',
            self::Revisi => 'Revisi',
            self::Selesai => 'Selesai',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Baru => 'hourglass_empty',
            self::Dikerjakan => 'edit',
            self::MenungguReview => 'rate_review',
            self::Revisi => 'replay',
            self::Selesai => 'check_circle',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Baru => 'bg-surface-container-low text-on-surface border border-outline',
            self::Dikerjakan => 'bg-primary-container text-on-primary-container',
            self::MenungguReview => 'bg-secondary-container text-on-secondary-container',
            self::Revisi => 'bg-warning-container text-on-warning-container',
            self::Selesai => 'bg-success-container text-on-success-container',
        };
    }

    /** Tahap alur kerja untuk bilah progres: 0 = belum mulai ... 3 = selesai. */
    public function stage(): int
    {
        return match ($this) {
            self::Baru => 0,
            self::Dikerjakan, self::Revisi => 1,
            self::MenungguReview => 2,
            self::Selesai => 3,
        };
    }

    /** Warna segmen bilah progres yang terisi. */
    public function progressClass(): string
    {
        return match ($this) {
            self::Revisi => 'bg-warning',
            self::Selesai => 'bg-success',
            default => 'bg-primary',
        };
    }

    /** Status yang menjadi tanggung jawab Editor. */
    public static function editorWork(): array
    {
        return [self::Baru, self::Dikerjakan, self::Revisi];
    }

    /** @return list<string> */
    public static function editorWorkValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::editorWork());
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
