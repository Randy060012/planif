<?php

namespace App\Http\Controllers;

use App\Http\Requests\DefinePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Services\Accounts\InvitationService;
use App\Services\Accounts\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PasswordController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $resets,
        private readonly InvitationService $invitations,
    ) {}

    public function request(): Response
    {
        return response()->view('auth.forgot-password');
    }

    public function email(ForgotPasswordRequest $request): RedirectResponse
    {
        return $this->resets->request($request->validated('email'))
            ? back()->with('notice', __('passwords.sent'))
            : back()->withErrors(['email' => 'Trop de demandes pour cette adresse. Réessayez dans une heure.']);
    }

    /**
     * Même page pour une invitation et une réinitialisation : seule la seconde
     * porte l'adresse e-mail dans le lien.
     */
    public function edit(Request $request, string $token): Response
    {
        $email = is_string($request->query('email')) ? $request->query('email') : '';
        $valid = $email === ''
            ? $this->invitations->findValid($token) !== null
            : $this->resets->isValid($email, $token);

        return $valid
            ? response()->view('auth.define-password', ['token' => $token, 'email' => $email])
            : response()->view('auth.invalid-link', ['isInvitation' => $email === ''], 410);
    }

    public function update(DefinePasswordRequest $request, string $token): RedirectResponse|Response
    {
        $email = (string) $request->validated('email');
        $password = $request->validated('password');
        $done = $email === ''
            ? $this->invitations->accept($token, $password)
            : $this->resets->reset($email, $token, $password);

        return $done
            ? redirect()->route('login')->with('notice', __('passwords.reset').' Connectez-vous.')
            : response()->view('auth.invalid-link', ['isInvitation' => $email === ''], 410);
    }
}
