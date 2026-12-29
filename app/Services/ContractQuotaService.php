<?php

namespace App\Services;

use App\Enums\ShiftStatus;
use App\Models\Employee;
use App\Models\Shift;
use App\Support\Period;
use App\Support\QuotaStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Heures planifiées face au quota. Les affectations annulées ne comptent pas ;
 * une affectation compte entière dans la période de sa date de début.
 */
class ContractQuotaService
{
    public function quotaMinutes(Employee $employee, Period $period): int
    {
        return (int) round(($period->isWeek() ? $employee->weeklyQuota() : $employee->monthlyQuota()) * 60);
    }

    public function status(Employee $employee, Period $period, ?int $excludingShiftId = null, int $extraMinutes = 0): QuotaStatus
    {
        $minutes = (int) $this->counted($period)
            ->where('employee_id', $employee->id)
            ->when($excludingShiftId, fn (Builder $shifts) => $shifts->whereKeyNot($excludingShiftId))
            ->sum('duration_minutes');

        return new QuotaStatus($minutes + $extraMinutes, $this->quotaMinutes($employee, $period));
    }

    /**
     * Une seule requête pour tous les employés demandés.
     *
     * @param  Collection<int, Employee>  $employees  avec leur type de contrat chargé
     * @return array<int, QuotaStatus> par identifiant d'employé
     */
    public function statuses(Collection $employees, Period $period): array
    {
        $minutes = $this->minutesByEmployee($period, $employees->pluck('id'));

        return $employees->mapWithKeys(fn (Employee $employee) => [
            $employee->id => new QuotaStatus($minutes[$employee->id] ?? 0, $this->quotaMinutes($employee, $period)),
        ])->all();
    }

    /**
     * Employés au-dessus de leur quota sur la période.
     *
     * @return list<int>
     */
    public function overrunEmployeeIds(Period $period): array
    {
        $minutes = $this->minutesByEmployee($period);

        return Employee::with('contractType')
            ->whereKey(array_keys($minutes))
            ->get()
            ->filter(fn (Employee $employee) => $minutes[$employee->id] > $this->quotaMinutes($employee, $period))
            ->modelKeys();
    }

    /**
     * @param  Collection<int, int>|null  $employeeIds
     * @return array<int, int>
     */
    private function minutesByEmployee(Period $period, ?Collection $employeeIds = null): array
    {
        return $this->counted($period)
            ->when($employeeIds, fn (Builder $shifts) => $shifts->whereIn('employee_id', $employeeIds))
            ->get(['employee_id', 'duration_minutes'])
            ->groupBy('employee_id')
            ->map(fn (Collection $shifts) => $shifts->sum('duration_minutes'))
            ->all();
    }

    /**
     * @return Builder<Shift>
     */
    private function counted(Period $period): Builder
    {
        return Shift::where('status', '!=', ShiftStatus::Cancelled)
            ->where('starts_at', '>=', $period->startsAt())
            ->where('starts_at', '<', $period->endsAt());
    }
}
