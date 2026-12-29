<?php

namespace App\Enums;

enum ShiftStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Validated => 'Validée',
            self::Cancelled => 'Annulée',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::Draft => '○',
            self::Validated => '✓',
            self::Cancelled => '—',
        };
    }
}
