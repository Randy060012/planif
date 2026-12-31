<?php

namespace App\Services\Planning;

use App\Enums\EmployeeStatus;
use App\Enums\ShiftStatus;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\ContractQuotaService;
use App\Services\SettingsRepository;
use App\Support\Period;
use App\Support\QuotaStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Lecture du planning. Grille, calendrier, tableau de bord et exports partent
 * tous d'ici : mêmes affectations, mêmes badges, mêmes totaux.
 */
class PlanningBoard
{
    public function __construct(
        private readonly ConflictDetectionService $conflicts,
        private readonly ContractQuotaService $quotas,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * Employés actifs, plus ceux qui ont une affectation sur la période.
     *
     * @param  (callable(Builder<Employee>): mixed)|null  $filter
     * @return Collection<int, PlanningRow> triée par nom
     */
    public function rows(Period $period, ?callable $filter = null): Collection
    {
        $shifts = $this->shifts($period);

        $employees = Employee::with(['homeSite', 'contractType'])
            ->where(fn (Builder $employees) => $employees
                ->where('status', EmployeeStatus::Active)
                ->orWhereIn('id', $shifts->filter(fn (Shift $shift) => $shift->starts_at >= $period->startsAt())->pluck('employee_id')->unique()))
            ->when($filter, $filter)
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->get();

        $byEmployee = $shifts->groupBy('employee_id');
        $rules = WorkingTimeRules::fromSettings($this->settings);
        $statuses = $this->statuses($employees, $period);

        return $employees->map(function (Employee $employee) use ($byEmployee, $period, $rules, $statuses): PlanningRow {
            $days = [];

            foreach ($this->cards($employee, $byEmployee[$employee->id] ?? collect(), $rules, $period) as $card) {
                $days[$card->slot->day()][] = $card;
            }

            $own = array_map(fn (array $byId) => $byId[$employee->id], $statuses);

            return new PlanningRow(
                $employee,
                $days,
                $own[$period->title()],
                array_keys(array_filter($own, fn (QuotaStatus $status) => $status->isOver())),
            );
        });
    }

    /** Une seule affectation, avec les mêmes badges que dans la grille. */
    public function card(Shift $shift, string $timezone): ShiftCard
    {
        $shift->loadMissing(['employee.homeSite', 'employee.contractType', 'site']);
        $period = Period::week($shift->starts_at->toImmutable(), $timezone);
        $shifts = $this->shifts($period, $shift->employee);

        return collect($this->cards($shift->employee, $shifts, WorkingTimeRules::fromSettings($this->settings), $period))
            ->sole(fn (ShiftCard $card) => $card->shift->is($shift));
    }

    /**
     * Totaux de la période, et de chaque mois qu'une semaine touche.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array<string, array<int, QuotaStatus>> par titre de période
     */
    private function statuses(Collection $employees, Period $period): array
    {
        $periods = [$period];

        if ($period->isWeek()) {
            $periods[] = Period::month($period->start, $period->timezone());
            $periods[] = Period::month($period->end->subDay(), $period->timezone());
        }

        $statuses = [];

        foreach ($periods as $each) {
            $statuses[$each->title()] ??= $this->quotas->statuses($employees, $each);
        }

        return $statuses;
    }

    /**
     * Un peu avant la période aussi : le repos se juge avec l'affectation d'avant.
     *
     * @return Collection<int, Shift>
     */
    private function shifts(Period $period, ?Employee $employee = null): Collection
    {
        return Shift::with('site')
            ->where('starts_at', '>=', $period->startsAt()->subDays(WorkingTimeRules::WINDOW_DAYS))
            ->where('starts_at', '<', $period->endsAt())
            ->when($employee, fn (Builder $shifts) => $shifts->where('employee_id', $employee->id))
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * @param  Collection<int, Shift>  $shifts  affectations de cet employé
     * @return list<ShiftCard>
     */
    private function cards(Employee $employee, Collection $shifts, WorkingTimeRules $rules, Period $period): array
    {
        $timezone = $period->timezone();
        $active = $shifts->reject(fn (Shift $shift) => $shift->status === ShiftStatus::Cancelled)->values();
        $slots = $active->map(fn (Shift $shift) => TimeSlot::fromShift($shift, $timezone))->all();
        $alerts = array_combine($active->pluck('id')->all(), $rules->alerts($slots));
        $cards = [];

        foreach ($shifts as $shift) {
            $slot = TimeSlot::fromShift($shift, $timezone);

            if (! $period->contains($slot->start)) {
                continue;
            }

            $shift->setRelation('employee', $employee);
            $conflict = $this->conflicts->conflict($shift, $employee, $shift->site, $slot);
            $cards[] = new ShiftCard($shift, $employee, $slot, [...($conflict ? [$conflict] : []), ...($alerts[$shift->id] ?? [])]);
        }

        return $cards;
    }
}
