<?php

namespace App\Http\Controllers;

use App\Services\BusinessContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BusinessContext $context): View
    {
        return view('dashboard', [
            'business' => $context->business(),
            'role' => $context->roleOf($request->user()),
        ]);
    }
}
