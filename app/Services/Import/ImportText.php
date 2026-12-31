<?php

namespace App\Services\Import;

use Illuminate\Support\Str;

final class ImportText
{
    /** « Prénom(s)  usuel » => « prenom s usuel » : sert à comparer, jamais à afficher. */
    public static function key(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))));
    }

    /** Espaces superflus retirés, y compris insécables ; caractères de contrôle supprimés. */
    public static function clean(string $value): string
    {
        return trim(preg_replace('/[\s\x{00A0}\x{202F}\x{FEFF}\p{Cc}]+/u', ' ', $value));
    }
}
