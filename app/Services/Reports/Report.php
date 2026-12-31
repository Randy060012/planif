<?php

namespace App\Services\Reports;

use App\Models\Business;
use App\Models\Employee;
use App\Models\Site;
use App\Services\Planning\PlanningRow;
use App\Services\Planning\ShiftCard;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Contenu d'un rapport. L'écran, le PDF, l'Excel et l'impression le lisent tous,
 * donc affichent les mêmes chiffres.
 */
final readonly class Report
{
    /**
     * @param  Collection<int, PlanningRow>  $rows
     */
    public function __construct(
        public Business $business,
        public Period $period,
        public Collection $rows,
        public ?Site $site,
        public ?Employee $employee,
    ) {}

    /**
     * Affectations de la portée choisie, sans les annulées.
     *
     * @return list<ShiftCard>
     */
    public function cards(PlanningRow $row): array
    {
        return array_values(array_filter(
            $row->activeCards(),
            fn (ShiftCard $card) => $this->site === null || $card->shift->site_id === $this->site->id,
        ));
    }

    /** @return list<ShiftCard> */
    public function cardsOn(PlanningRow $row, CarbonImmutable $day): array
    {
        return array_values(array_filter($this->cards($row), fn (ShiftCard $card) => $card->slot->day() === $day->toDateString()));
    }

    /** Minutes sur le site choisi. */
    public function siteMinutes(PlanningRow $row): int
    {
        return array_sum(array_map(fn (ShiftCard $card) => $card->shift->duration_minutes, $this->cards($row)));
    }

    public function scope(): string
    {
        $parts = array_filter([
            $this->employee ? "{$this->employee->first_name} {$this->employee->last_name}" : null,
            $this->site?->name,
        ]);

        return $parts === [] ? "Toute l'entreprise" : implode(', ', $parts);
    }

    /**
     * Semaines à dessiner : une seule, ou celles que le mois touche.
     *
     * @return list<list<CarbonImmutable|null>> null hors de la période
     */
    public function weeks(): array
    {
        $weeks = [];

        for ($monday = $this->period->start->startOfWeek(CarbonImmutable::MONDAY); $monday < $this->period->end; $monday = $monday->addWeek()) {
            $weeks[] = array_map(
                fn (int $offset) => $this->period->contains($day = $monday->addDays($offset)) ? $day : null,
                range(0, 6),
            );
        }

        return $weeks;
    }

    public function filename(string $extension): string
    {
        $period = $this->period->isWeek()
            ? 'semaine-'.$this->period->start->isoFormat('GGGG-[S]WW')
            : $this->period->start->format('Y-m');

        return Str::slug("planning-{$this->business->name}-{$period}").'.'.$extension;
    }
}
