<?php

namespace App\Services\Accounts;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginService
{
    /**
     * Connecte l'utilisateur ou lève une erreur de validation. Adresse inconnue,
     * mauvais mot de passe, compte désactivé et invitation non acceptée donnent
     * le même message.
     *
     * @throws ValidationException
     */
    public function attempt(string $email, string $password, string $ip): void
    {
        $key = 'login:'.hash('sha256', $email.'|'.$ip);

        if (RateLimiter::tooManyAttempts($key, config('planning.login.max_attempts'))) {
            throw ValidationException::withMessages([
                'email' => trans_choice('auth.throttle', $minutes = (int) ceil(RateLimiter::availableIn($key) / 60), ['minutes' => $minutes]),
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => true])) {
            RateLimiter::hit($key, config('planning.login.lockout_seconds'));

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
    }
}
