<?php

namespace App\Services\Planning;

use App\Enums\ShiftIssueCode;
use App\Services\SettingsRepository;
use App\Support\Format;

/**
 * Alertes sur le temps de travail d'un employé. Sans base de données : la grille
 * et l'enregistrement appliquent exactement les mêmes règles. Une limite
 * atteinte juste n'est pas une alerte.
 */
final readonly class WorkingTimeRules
{
    /** Durée à lire avant et après un créneau pour juger le repos (48 h au plus). */
    public const WINDOW_DAYS = 3;

    public function __construct(
        private int $maxDailyMinutes,
        private int $minRestMinutes,
        private int $minTravelMinutes,
        private int $breakThresholdMinutes,
        private int $minBreakMinutes,
    ) {}

    public static function fromSettings(SettingsRepository $settings): self
    {
        $values = $settings->all();

        return new self(
            (int) round((float) $values['max_daily_hours'] * 60),
            (int) round((float) $values['min_rest_hours'] * 60),
            (int) $values['travel_min_minutes'],
            (int) round((float) $values['break_threshold_hours'] * 60),
            (int) $values['min_break_minutes'],
        );
    }

    /**
     * @param  list<TimeSlot>  $slots  créneaux non annulés d'un seul employé
     * @return array<int, list<ShiftIssue>> alertes, par position dans $slots
     */
    public function alerts(array $slots): array
    {
        $alerts = array_fill(0, count($slots), []);
        $order = array_keys($slots);
        usort($order, fn (int $a, int $b) => $slots[$a]->start <=> $slots[$b]->start ?: $a <=> $b);

        $daily = [];
        foreach ($slots as $slot) {
            $daily[$slot->day()] = ($daily[$slot->day()] ?? 0) + $slot->minutes();
        }

        $previous = null;
        foreach ($order as $index) {
            $slot = $slots[$index];

            if ($daily[$slot->day()] > $this->maxDailyMinutes) {
                $alerts[$index][] = new ShiftIssue(ShiftIssueCode::DailyMax, sprintf(
                    'Durée : %s le %s (maximum %s).', Format::duration($daily[$slot->day()]), $slot->dayLabel(), Format::hours($this->maxDailyMinutes),
                ));
            }

            if ($previous !== null) {
                $gap = intdiv($slot->start->getTimestamp() - $previous->end->getTimestamp(), 60);

                if ($previous->day() !== $slot->day() && $gap < $this->minRestMinutes) {
                    $alerts[$index][] = new ShiftIssue(ShiftIssueCode::RestMin, sprintf(
                        'Repos : %s entre %s et %s (minimum %s).', Format::duration(max(0, $gap)), $previous->dayLabel(), $slot->dayLabel(), Format::hours($this->minRestMinutes),
                    ));
                }

                if ($previous->day() === $slot->day() && $previous->siteId !== $slot->siteId && $gap < $this->minTravelMinutes) {
                    $alerts[$index][] = new ShiftIssue(ShiftIssueCode::Travel, sprintf(
                        'Trajet : %d min entre deux sites le %s (minimum %d min).', max(0, $gap), $slot->dayLabel(), $this->minTravelMinutes,
                    ));
                }
            }

            if ($slot->grossMinutes() > $this->breakThresholdMinutes && $slot->breakMinutes < $this->minBreakMinutes) {
                $alerts[$index][] = new ShiftIssue(ShiftIssueCode::BreakMin, sprintf(
                    'Pause : %d min le %s (minimum %d min au-delà de %s).', $slot->breakMinutes, $slot->dayLabel(), $this->minBreakMinutes, Format::hours($this->breakThresholdMinutes),
                ));
            }

            $previous = $slot;
        }

        return $alerts;
    }
}
