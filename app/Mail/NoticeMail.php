<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $title, public string $recipientName, public string $body) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reply', with: [
            'name' => $this->recipientName,
            'body' => $this->body,
            'question' => null,
            'url' => route('vendor.dashboard'),
            'button' => 'Open seller panel',
        ]);
    }
}
