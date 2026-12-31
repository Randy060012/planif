<?php

namespace App\Services\Planning;

use App\Models\Employee;
use App\Support\QuotaStatus;

/**
 * Un employé sur une période : ses affectations par jour et ses heures.
 */
final readonly class PlanningRow
{
    /**
     * @param  array<string, list<ShiftCard>>  $days  par jour local
     * @param  list<string>  $overruns  périodes dépassées (« Semaine 41 », « Octobre 2026 »)
     */
    public function __construct(
        public Employee $employee,
        public array $days,
        public QuotaStatus $quota,
        public array $overruns,
    ) {}

    /**
     * @return list<ShiftCard>
     */
    public function cards(): array
    {
        return array_merge(...array_values($this->days) ?: [[]]);
    }

    /**
     * @return list<ShiftCard>
     */
    public function activeCards(): array
    {
        return array_values(array_filter($this->cards(), fn (ShiftCard $card) => ! $card->isCancelled()));
    }

    /**
     * @return list<string>
     */
    public function alertLabels(): array
    {
        $labels = $this->overruns === [] ? [] : ['Dépassement'];

        foreach ($this->activeCards() as $card) {
            $labels = [...$labels, ...$card->labels()];
        }

        return array_values(array_unique($labels));
    }

    /**
     * Site de rattachement et sites où l'employé travaille sur la période.
     *
     * @return list<string>
     */
    public function siteNames(): array
    {
        return array_values(array_unique([
            $this->employee->homeSite->name,
            ...array_map(fn (ShiftCard $card) => $card->shift->site->name, $this->activeCards()),
        ]));
    }
}
