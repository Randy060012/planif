<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitationMail extends Mailable
{
    public function __construct(
        public readonly string $businessName,
        public readonly string $userName,
        public readonly string $url,
        public readonly int $hours,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), $this->businessName),
            subject: "Votre accès au planning de {$this->businessName}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation', text: 'emails.invitation-text');
    }
}
