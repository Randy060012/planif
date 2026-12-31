<?php

namespace App\Support;

final class PhoneNumber
{
    /**
     * Numéro au format international (« +33612345678 »), ou null s'il est invalide.
     * Un numéro sans préfixe pays reçoit celui de l'entreprise.
     */
    public static function normalize(string $raw, string $prefix, bool $stripLeadingZero): ?string
    {
        $value = preg_replace('/[\s.\-()\/\x{00A0}\x{202F}]+/u', '', trim($raw));

        if (str_starts_with($value, '00')) {
            $value = '+'.substr($value, 2);
        }

        if (! str_starts_with($value, '+')) {
            $value = $prefix.($stripLeadingZero && str_starts_with($value, '0') ? substr($value, 1) : $value);
        }

        return preg_match('/^\+[1-9]\d{6,14}$/', $value) === 1 ? $value : null;
    }
}
