<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeStatus;
use App\Http\Requests\EmployeeRequest;
use App\Http\Requests\TableRequest;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\ContractQuotaService;
use App\Services\EmployeeService;
use App\Services\SettingsRepository;
use App\Services\Tables\EmployeeTable;
use App\Support\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly EmployeeService $employees,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Employee::class);

        return view('employees.index', [
            'activeCount' => Employee::where('status', EmployeeStatus::Active)->count(),
            'total' => Employee::count(),
            'siteNames' => Site::orderBy('name')->pluck('name'),
            'contractNames' => ContractType::orderBy('name')->pluck('name'),
        ]);
    }

    public function data(TableRequest $request, EmployeeTable $table): JsonResponse
    {
        Gate::authorize('viewAny', Employee::class);

        return response()->json($table->data($request));
    }

    public function create(): View
    {
        Gate::authorize('create', Employee::class);

        return $this->form(new Employee([
            'status' => EmployeeStatus::Active,
            'start_date' => now($this->context->business()->timezone)->toDateString(),
        ]));
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $employee = $this->employees->create($request->validated());

        return redirect()->route('employees.show', $employee)->with('status', "Employé ajouté : {$employee->matricule}.");
    }

    public function show(Employee $employee, ContractQuotaService $quotas): View
    {
        Gate::authorize('view', $employee);

        $timezone = $this->context->business()->timezone;
        $employee->load(['homeSite', 'contractType']);
        $week = Period::week(null, $timezone);

        return view('employees.show', [
            'employee' => $employee,
            'week' => $quotas->status($employee, $week),
            'month' => $quotas->status($employee, Period::month(null, $timezone)),
            'period' => $week,
            'shifts' => $employee->shifts()->with('site')
                ->where('starts_at', '>=', $week->startsAt())
                ->orderBy('starts_at')
                ->limit(14)
                ->get(),
        ]);
    }

    public function edit(Employee $employee): View
    {
        Gate::authorize('update', $employee);

        return $this->form($employee);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $this->employees->update($employee, $request->validated());

        return redirect()->route('employees.show', $employee)->with('status', 'Employé enregistré.');
    }

    /** Un site ou un contrat inactif n'est plus proposé, sauf s'il est déjà celui de l'employé. */
    private function form(Employee $employee): View
    {
        $settings = app(SettingsRepository::class);

        return view('employees.form', [
            'employee' => $employee,
            'sites' => Site::where(fn ($sites) => $sites->where('is_active', true)->orWhere('id', $employee->home_site_id))->orderBy('name')->pluck('name', 'id'),
            'contracts' => ContractType::where(fn ($types) => $types->where('is_active', true)->orWhere('id', $employee->contract_type_id))->orderBy('name')->get(),
            'phonePrefix' => $settings->get(SettingsRepository::PHONE_PREFIX),
            'matriculeFormat' => $settings->get('matricule_format'),
        ]);
    }
}
