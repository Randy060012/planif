<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Uploaded = 'uploaded';
    case Mapped = 'mapped';
    case Validated = 'validated';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /** @return array{0: string, 1: string, 2: string} libellé, couleur et symbole du badge */
    public function badge(): array
    {
        return match ($this) {
            self::Uploaded => ['Fichier déposé', 'draft', '○'],
            self::Mapped => ['Colonnes associées', 'draft', '○'],
            self::Validated => ['Aperçu prêt', 'info', '•'],
            self::Completed => ['Terminé', 'success', '✓'],
            self::Failed => ['Échoué', 'danger', '✕'],
            self::Cancelled => ['Annulé', '', '—'],
        };
    }
}
