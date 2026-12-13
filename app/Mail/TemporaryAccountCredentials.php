<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TemporaryAccountCredentials extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $email,
        public string $temporaryPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Vos identifiants provisoires ESAG-NDE',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.accounts.temporary-credentials',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
