<?php

namespace App\Mail;

use App\Models\ExamGroup;
use App\Models\SchoolStudent;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExamResultPublishedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ExamGroup $examGroup,
        public SchoolStudent $schoolStudent,
        public string $resultsUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        $exam = $this->examGroup->exam;

        return new Envelope(
            subject: "Đã có điểm thi môn {$exam?->subject_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.exam-result-published',
        );
    }
}
