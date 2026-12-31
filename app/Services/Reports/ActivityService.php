<?php

namespace App\Services\Reports;

use App\Enums\ShiftStatus;
use App\Models\Shift;
use App\Models\Site;
use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Totaux d'activité de l'entreprise active, sans les affectations annulées.
 */
class ActivityService
{
    /**
     * @return array<int, int> minutes par site
     */
    public function minutesBySite(Period $period): array
    {
        return $this->shifts($period)->get(['site_id', 'duration_minutes'])
            ->groupBy('site_id')
            ->map(fn (Collection $shifts) => $shifts->sum('duration_minutes'))
            ->all();
    }

    /**
     * @return array<string, int> minutes par jour local (« 2026-10-05 »)
     */
    public function minutesByDay(Period $period): array
    {
        $byDay = $this->shifts($period)->get(['starts_at', 'duration_minutes'])
            ->groupBy(fn (Shift $shift) => $shift->starts_at->setTimezone($period->timezone())->toDateString())
            ->map(fn (Collection $shifts) => $shifts->sum('duration_minutes'));

        return $this->fill($period, $byDay);
    }

    /**
     * @return array<string, int> nombre de personnes différentes par jour local
     */
    public function peopleByDay(Period $period, Site $site): array
    {
        $byDay = $this->shifts($period)->where('site_id', $site->id)->get(['starts_at', 'employee_id'])
            ->groupBy(fn (Shift $shift) => $shift->starts_at->setTimezone($period->timezone())->toDateString())
            ->map(fn (Collection $shifts) => $shifts->unique('employee_id')->count());

        return $this->fill($period, $byDay);
    }

    /**
     * @param  Collection<string, int>  $byDay
     * @return array<string, int>
     */
    private function fill(Period $period, Collection $byDay): array
    {
        return collect($period->days())
            ->mapWithKeys(fn ($day) => [$day->toDateString() => $byDay[$day->toDateString()] ?? 0])
            ->all();
    }

    /**
     * @return Builder<Shift>
     */
    private function shifts(Period $period): Builder
    {
        return Shift::where('status', '!=', ShiftStatus::Cancelled)
            ->where('starts_at', '>=', $period->startsAt())
            ->where('starts_at', '<', $period->endsAt());
    }
}
