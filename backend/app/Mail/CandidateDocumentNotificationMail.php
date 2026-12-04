<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CandidateDocumentNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $subjectLine,
        public readonly string $bodyText,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<div style="font-family:Outfit,Arial,sans-serif;color:#1B3054;padding:16px">'
                .'<h2 style="margin:0 0 8px">24/7 Recruitment • Foreign Recruit</h2>'
                .'<p style="line-height:1.5">'.nl2br(e($this->bodyText)).'</p>'
                .'</div>',
        );
    }
}
