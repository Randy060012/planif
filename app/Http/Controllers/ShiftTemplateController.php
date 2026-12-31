<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShiftTemplateRequest;
use App\Models\ShiftTemplate;
use App\Services\BusinessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShiftTemplateController extends Controller
{
    public function __construct(private readonly BusinessContext $context) {}

    public function index(): View
    {
        Gate::authorize('viewAny', ShiftTemplate::class);

        return view('shift-templates.index', [
            'shiftTemplates' => ShiftTemplate::orderBy('starts_at_time')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ShiftTemplate::class);

        return view('shift-templates.form', ['shiftTemplate' => new ShiftTemplate(['is_active' => true])]);
    }

    public function store(ShiftTemplateRequest $request): RedirectResponse
    {
        $this->context->business()->shiftTemplates()->create($request->validated());

        return redirect()->route('shift-templates.index')->with('status', 'Modèle ajouté.');
    }

    public function edit(ShiftTemplate $shiftTemplate): View
    {
        Gate::authorize('update', $shiftTemplate);

        return view('shift-templates.form', ['shiftTemplate' => $shiftTemplate]);
    }

    public function update(ShiftTemplateRequest $request, ShiftTemplate $shiftTemplate): RedirectResponse
    {
        $shiftTemplate->update($request->validated());

        return redirect()->route('shift-templates.index')->with('status', 'Modèle enregistré.');
    }
}
