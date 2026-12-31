<?php

namespace App\Services\Tables;

use App\Enums\EmployeeStatus;
use App\Enums\ShiftStatus;
use App\Http\Requests\TableRequest;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\ContractQuotaService;
use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;

/**
 * Liste des employés : recherche, tri, filtres et pagination côté serveur.
 */
class EmployeeTable
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly ContractQuotaService $quotas,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(TableRequest $request): array
    {
        $week = Period::week(null, $this->context->business()->timezone);
        $query = Employee::query();

        foreach ($request->terms() as $term) {
            $query->where(fn (Builder $match) => $match
                ->where('last_name', 'like', $term)
                ->orWhere('first_name', 'like', $term)
                ->orWhere('matricule', 'like', $term)
                ->orWhere('phone', 'like', $term));
        }

        if ($site = $request->filter(2)) {
            $query->whereHas('homeSite', fn (Builder $sites) => $sites->where('name', $site));
        }

        if ($contract = $request->filter(3)) {
            $query->whereHas('contractType', fn (Builder $contracts) => $contracts->where('name', $contract));
        }

        if ($status = $request->filter(5)) {
            $query->where('status', $status === 'Actif' ? EmployeeStatus::Active : EmployeeStatus::Inactive);
        }

        if ($request->filter(7) !== null) {
            $query->whereIn('id', $this->quotas->overrunEmployeeIds($week));
        }

        $filtered = $query->count();
        $this->sort($query, $request);

        $employees = $query
            ->with(['homeSite', 'contractType'])
            ->withSum(['shifts as week_minutes' => fn (Builder $shifts) => $shifts
                ->where('status', '!=', ShiftStatus::Cancelled)
                ->where('starts_at', '>=', $week->startsAt())
                ->where('starts_at', '<', $week->endsAt())], 'duration_minutes')
            ->offset($request->offset())
            ->limit($request->limit())
            ->get();

        return [
            'draw' => $request->integer('draw'),
            'recordsTotal' => Employee::count(),
            'recordsFiltered' => $filtered,
            'data' => $employees->map(fn (Employee $employee) => $this->row($employee))->all(),
        ];
    }

    private function sort(Builder $query, TableRequest $request): void
    {
        $direction = $request->sortDirection();

        match ($request->sortColumn()) {
            0 => $query->orderBy('matricule', $direction),
            2 => $query->orderBy(Site::select('name')->whereColumn('sites.id', 'employees.home_site_id'), $direction),
            3 => $query->orderBy(ContractType::select('name')->whereColumn('contract_types.id', 'employees.contract_type_id'), $direction),
            5 => $query->orderBy('status', $direction),
            6 => $query->orderBy('week_minutes', $direction),
            default => $query->orderBy('last_name', $direction)->orderBy('first_name', $direction),
        };

        $query->orderBy('id');
    }

    /**
     * Cellules HTML : chaque valeur passe par une vue Blade, donc échappée.
     *
     * @return list<string>
     */
    private function row(Employee $employee): array
    {
        $minutes = (int) $employee->week_minutes;

        return array_map(
            fn (string $cell) => trim(view('employees.cell', ['cell' => $cell, 'employee' => $employee, 'minutes' => $minutes])->render()),
            ['matricule', 'name', 'site', 'contract', 'phone', 'status', 'hours', 'alert', 'actions'],
        );
    }
}
