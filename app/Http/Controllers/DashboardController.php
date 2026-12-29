<?php

namespace App\Http\Controllers;

use App\Services\BusinessContext;
use App\Services\Businesses\ActiveBusinessSelector;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BusinessContext $context, ActiveBusinessSelector $selector): View
    {
        return view('dashboard', [
            'business' => $context->business(),
            'role' => $context->roleOf($request->user()),
            'canSwitch' => $selector->available($request->user())->count() > 1,
        ]);
    }
}
