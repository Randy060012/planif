<?php

namespace App\Http\Controllers;

use App\Http\Requests\BusinessRequest;
use App\Models\Business;
use App\Services\BusinessContext;
use App\Services\Businesses\ActiveBusinessSelector;
use App\Services\Businesses\BusinessService;
use App\Services\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Réservé au propriétaire.
 */
class BusinessController extends Controller
{
    public function index(): View
    {
        Gate::authorize('businesses.manage');

        return view('businesses.index', ['businesses' => Business::withCount('users')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        Gate::authorize('businesses.manage');

        return view('businesses.form', ['business' => new Business(['is_active' => true]), 'phonePrefix' => null]);
    }

    public function store(BusinessRequest $request, BusinessService $businesses, ActiveBusinessSelector $selector): RedirectResponse
    {
        $data = $request->safe();
        $business = $businesses->create($data->except('phone_prefix'), $data->phone_prefix);
        $selector->activate($business, $request->session());

        return redirect()->route('settings.users.create')->with('status', "Entreprise créée : {$business->name}. Invitez son premier administrateur, ou faites-le plus tard.");
    }

    public function edit(Business $business, BusinessContext $context, SettingsRepository $settings): View
    {
        Gate::authorize('businesses.manage');

        return view('businesses.form', [
            'business' => $business,
            'phonePrefix' => $context->runAs($business, fn () => $settings->get(SettingsRepository::PHONE_PREFIX)),
        ]);
    }

    public function update(BusinessRequest $request, Business $business, BusinessService $businesses): RedirectResponse
    {
        $data = $request->safe();
        $businesses->update($business, $data->except('phone_prefix'), $data->phone_prefix, $request->user());

        return redirect()->route('businesses.index')->with('status', 'Entreprise enregistrée.');
    }
}
