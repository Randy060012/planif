<?php

namespace App\Enums;

enum ImportRowStatus: string
{
    case ToCreate = 'to_create';
    case ToUpdate = 'to_update';
    case Duplicate = 'duplicate';
    case Error = 'error';
    case Imported = 'imported';
    case Skipped = 'skipped';

    /** @return array{0: string, 1: string, 2: string} libellé, couleur et symbole du badge */
    public function badge(): array
    {
        return match ($this) {
            self::ToCreate => ['À créer', 'success', '+'],
            self::ToUpdate => ['À mettre à jour', 'info', '↻'],
            self::Duplicate => ['Doublon', 'warning', '▲'],
            self::Error => ['Erreur', 'danger', '✕'],
            self::Imported => ['Importée', 'success', '✓'],
            self::Skipped => ['Ignorée', '', '—'],
        };
    }
}
