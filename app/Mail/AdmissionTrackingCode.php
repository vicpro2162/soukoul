<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdmissionTrackingCode extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $firstName,
        public readonly string $code,
        public readonly ?string $verificationUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->verificationUrl
                ? 'Confirmez votre préinscription ESAG-NDE'
                : 'Votre nouveau code de suivi ESAG-NDE',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admissions.tracking-code',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
