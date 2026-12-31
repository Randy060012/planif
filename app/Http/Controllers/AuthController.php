<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\Accounts\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginService $login): RedirectResponse
    {
        $login->attempt($request->validated('email'), $request->validated('password'), $request->ip());

        $request->session()->regenerate();

        // SetCurrentBusiness redirige vers le choix s'il y a plusieurs entreprises.
        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
