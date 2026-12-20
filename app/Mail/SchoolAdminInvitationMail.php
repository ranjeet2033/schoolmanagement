<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolAdminInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $schoolName,
        public string $adminName,
        public string $inviteUrl,
        public string $expiresAtFormatted,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Set your School Admin password · {$this->schoolName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.school-admin-invite',
        );
    }
}
