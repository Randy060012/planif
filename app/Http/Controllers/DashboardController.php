<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\Businesses\ActiveBusinessSelector;
use App\Services\Reports\DashboardService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BusinessContext $context, DashboardService $dashboard, ActiveBusinessSelector $selector): View
    {
        $business = $context->business();
        $date = $request->query('date');
        $week = Period::week(is_string($date) ? $date : null, $business->timezone);
        $businesses = $request->user()->can('dashboard.consolidated') ? $selector->available($request->user()) : collect();

        return view('dashboard', [
            ...$dashboard->overview($week),
            'business' => $business,
            'week' => $week,
            'todayDate' => Period::day(null, $business->timezone)->toDateString(),
            'businesses' => $businesses,
            'figures' => $dashboard->consolidated($businesses),
            'needsSetup' => Site::doesntExist() || Employee::doesntExist(),
        ]);
    }
}
