<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdmissionStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $firstName,
        public readonly string $statusLabel,
        public readonly ?string $publicMessage,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Mise à jour de votre dossier ESAG-NDE',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admissions.status-updated',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
