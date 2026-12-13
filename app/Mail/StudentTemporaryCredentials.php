<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentTemporaryCredentials extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $firstName,
        public readonly string $studentNumber,
        public readonly string $temporaryPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre accès étudiant ESAG-NDE',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.students.temporary-credentials',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
