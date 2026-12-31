<?php

namespace App\Services\Reports;

use App\Enums\EmployeeStatus;
use App\Enums\ShiftStatus;
use App\Models\Business;
use App\Models\Employee;
use App\Models\ShiftTemplate;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\Planning\PlanningBoard;
use App\Services\Planning\PlanningRow;
use App\Services\Planning\ShiftCard;
use App\Support\ClockTime;
use App\Support\Period;
use Illuminate\Support\Collection;

/**
 * Indicateurs d'une entreprise, tirés des mêmes lignes que la grille du planning.
 */
class DashboardService
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly PlanningBoard $board,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function overview(Period $week): array
    {
        $rows = $this->board->rows($week);
        $cards = $rows->flatMap->activeCards();
        $today = Period::day(null, $week->timezone());

        return [
            ...$this->figures($rows, $cards),
            'overruns' => $rows->filter(fn (PlanningRow $row) => $row->overruns !== [])->values(),
            'conflicts' => $cards->filter->hasConflict()->values(),
            'warnings' => $cards->filter(fn (ShiftCard $card) => $card->issues !== [] && ! $card->hasConflict())->values(),
            'drafts' => $cards->filter(fn (ShiftCard $card) => $card->shift->status === ShiftStatus::Draft)->count(),
            'days' => $this->minutesByDay($week, $cards),
            'today' => $this->today($week->contains($today) ? $rows : $this->board->rows(Period::week($today, $week->timezone())), $today->toDateString()),
        ];
    }

    /**
     * Vue consolidée du propriétaire. Chaque entreprise est lue dans son propre
     * contexte, l'une après l'autre : aucune requête ne mélange deux entreprises.
     *
     * @param  Collection<int, Business>  $businesses
     * @return array<int, array<string, int>> par identifiant d'entreprise
     */
    public function consolidated(Collection $businesses): array
    {
        return $businesses->mapWithKeys(fn (Business $business) => [
            $business->id => $this->context->runAs($business, function () use ($business): array {
                $rows = $this->board->rows(Period::week(null, $business->timezone));

                return $this->figures($rows, $rows->flatMap->activeCards());
            }),
        ])->all();
    }

    /**
     * @param  Collection<int, PlanningRow>  $rows
     * @param  Collection<int, ShiftCard>  $cards
     * @return array{employees: int, sites: int, minutes: int, problems: int}
     */
    private function figures(Collection $rows, Collection $cards): array
    {
        return [
            'employees' => Employee::where('status', EmployeeStatus::Active)->count(),
            'sites' => Site::where('is_active', true)->count(),
            'minutes' => $cards->sum(fn (ShiftCard $card) => $card->shift->duration_minutes),
            'problems' => $rows->filter(fn (PlanningRow $row) => $row->overruns !== [])->count() + $cards->filter->hasConflict()->count(),
        ];
    }

    /**
     * @param  Collection<int, ShiftCard>  $cards
     * @return array<string, int>
     */
    private function minutesByDay(Period $week, Collection $cards): array
    {
        $byDay = $cards->groupBy(fn (ShiftCard $card) => $card->slot->day());

        return collect($week->days())
            ->mapWithKeys(fn ($day) => [$day->toDateString() => ($byDay[$day->toDateString()] ?? collect())->sum(fn (ShiftCard $card) => $card->shift->duration_minutes)])
            ->all();
    }

    /**
     * Planning du jour : par site, nombre de personnes et répartition par modèle.
     *
     * @param  Collection<int, PlanningRow>  $rows
     * @return list<array{site: Site, people: int, detail: string}>
     */
    private function today(Collection $rows, string $today): array
    {
        $names = ShiftTemplate::where('is_active', true)->get()
            ->mapWithKeys(fn (ShiftTemplate $template) => [ClockTime::short($template->starts_at_time).'-'.ClockTime::short($template->ends_at_time) => mb_strtolower($template->name)]);

        return $rows
            ->flatMap(fn (PlanningRow $row) => array_filter($row->days[$today] ?? [], fn (ShiftCard $card) => ! $card->isCancelled()))
            ->groupBy(fn (ShiftCard $card) => $card->shift->site_id)
            ->map(fn (Collection $cards) => [
                'site' => $cards[0]->shift->site,
                'people' => $cards->unique(fn (ShiftCard $card) => $card->employee->id)->count(),
                'detail' => $cards
                    ->sortBy(fn (ShiftCard $card) => $card->slot->start->getTimestamp())
                    ->countBy(fn (ShiftCard $card) => $names[$card->slot->hours()] ?? $card->slot->hours())
                    ->map(fn (int $count, string $name) => "{$count} {$name}")
                    ->join(' · '),
            ])
            ->sortBy(fn (array $line) => $line['site']->name)
            ->values()
            ->all();
    }
}
