<?php

namespace App\Enums;

enum Role: string
{
    case Svp = 'svp';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::Svp => 'Supervisor',
            self::Editor => 'Editor',
        };
    }
}
