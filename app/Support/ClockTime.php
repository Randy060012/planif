<?php

namespace App\Support;

/**
 * Heures d'horloge « HH:MM », sans date.
 */
final class ClockTime
{
    public static function minutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }

    /** Minutes entre deux heures ; une fin avant ou égale au début est le lendemain. */
    public static function span(string $start, string $end): int
    {
        $minutes = self::minutes($end) - self::minutes($start);

        return $minutes > 0 ? $minutes : $minutes + 1440;
    }

    public static function short(string $time): string
    {
        return substr($time, 0, 5);
    }
}
