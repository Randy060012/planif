<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingsRequest;
use App\Models\Invitation;
use App\Services\BusinessContext;
use App\Services\Businesses\BusinessService;
use App\Services\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(BusinessContext $context, SettingsRepository $settings): View
    {
        Gate::authorize('settings.manage');

        return view('settings.edit', [
            'business' => $context->business(),
            'values' => $settings->all(),
            'defaults' => config('planning.settings'),
            'users' => $context->business()->users()->orderBy('name')->get(),
            'pendingCount' => Invitation::whereNull('accepted_at')->where('expires_at', '>', now())->count(),
        ]);
    }

    public function update(SettingsRequest $request, BusinessService $businesses): RedirectResponse
    {
        $businesses->updateSettings($request->validated(), $request->user());

        return redirect()->route('settings.edit')->with('status', 'Paramètres enregistrés.');
    }
}
