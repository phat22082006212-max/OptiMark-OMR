<?php

namespace App\Mail;

use App\Models\SchoolStudent;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentAccountCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SchoolStudent $schoolStudent,
        public User $user,
        public string $temporaryPassword,
        public string $loginUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tài khoản sinh viên OptiMark OMR',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.student-account-created',
        );
    }
}
