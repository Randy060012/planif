<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChooseBusinessRequest;
use App\Services\Businesses\ActiveBusinessSelector;
use App\Services\Reports\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActiveBusinessController extends Controller
{
    public function __construct(private readonly ActiveBusinessSelector $selector) {}

    public function create(Request $request, DashboardService $dashboard): View
    {
        $businesses = $this->selector->available($request->user());

        return view('businesses.choose', [
            'businesses' => $businesses,
            // Le propriétaire arrive ici : c'est sa vue consolidée.
            'figures' => $request->user()->can('dashboard.consolidated') ? $dashboard->consolidated($businesses) : [],
            'current' => $this->selector->current($request->user(), $request->session()),
        ]);
    }

    public function store(ChooseBusinessRequest $request): RedirectResponse
    {
        $business = $request->business();
        $isSwitch = $this->selector->current($request->user(), $request->session()) !== null;

        $this->selector->activate($business, $request->session());

        // En cas de changement, jamais la page courante : elle peut désigner un
        // objet de l'autre entreprise.
        if ($isSwitch) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard'));
    }
}
