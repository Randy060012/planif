<?php

namespace App\Services;

use DateTimeInterface;
use InvalidArgumentException;

/**
 * Calcul des durées. Les totaux par jour, semaine et mois arrivent en phase 4.
 */
class WorkingTimeCalculator
{
    /**
     * Durée travaillée en minutes : fin moins début, moins la pause.
     */
    public function minutes(DateTimeInterface $startsAt, DateTimeInterface $endsAt, int $breakMinutes = 0): int
    {
        $minutes = intdiv($endsAt->getTimestamp() - $startsAt->getTimestamp(), 60) - $breakMinutes;

        if ($breakMinutes < 0 || $minutes <= 0) {
            throw new InvalidArgumentException('La fin doit suivre le début et la pause être plus courte que la durée.');
        }

        return $minutes;
    }
}
