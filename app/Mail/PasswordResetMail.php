<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordResetMail extends Mailable
{
    public function __construct(
        public readonly string $senderName,
        public readonly string $userName,
        public readonly string $url,
        public readonly int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), $this->senderName),
            subject: 'Choisir un nouveau mot de passe',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-reset', text: 'emails.password-reset-text');
    }
}
