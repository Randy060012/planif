<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeStatus;
use App\Http\Requests\ContractTypeRequest;
use App\Models\ContractType;
use App\Services\BusinessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContractTypeController extends Controller
{
    public function __construct(private readonly BusinessContext $context) {}

    public function index(): View
    {
        Gate::authorize('viewAny', ContractType::class);

        return view('contract-types.index', [
            'contractTypes' => ContractType::withCount(['employees' => fn ($employees) => $employees->where('status', EmployeeStatus::Active)])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ContractType::class);

        return view('contract-types.form', ['contractType' => new ContractType(['is_active' => true])]);
    }

    public function store(ContractTypeRequest $request): RedirectResponse
    {
        $this->context->business()->contractTypes()->create($request->validated());

        return redirect()->route('contract-types.index')->with('status', 'Type de contrat ajouté.');
    }

    public function edit(ContractType $contractType): View
    {
        Gate::authorize('update', $contractType);

        return view('contract-types.form', ['contractType' => $contractType]);
    }

    public function update(ContractTypeRequest $request, ContractType $contractType): RedirectResponse
    {
        $contractType->update($request->validated());

        return redirect()->route('contract-types.index')->with('status', 'Type de contrat enregistré.');
    }
}
