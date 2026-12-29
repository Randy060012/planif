<?php

namespace App\Services\Accounts;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envoi synchrone des deux e-mails techniques. Un échec ne bloque jamais
 * l'action : l'écran affiche alors le lien à copier.
 */
class AccountMailer
{
    public function isConfigured(): bool
    {
        return config('mail.default') !== 'log';
    }

    public function send(string $email, Mailable $mail): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            Mail::to($email)->send($mail);

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
