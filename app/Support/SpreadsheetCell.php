<?php

namespace App\Support;

/**
 * Texte sans danger pour un tableur : une valeur qui ressemble à une formule
 * reçoit une apostrophe en préfixe (Excel et CSV).
 */
final class SpreadsheetCell
{
    public static function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
