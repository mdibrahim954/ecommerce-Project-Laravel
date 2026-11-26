<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address((string) setting('email'), (string) setting('store_name'))],
            subject: 'Re: '.$this->contactMessage->subject,
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reply', with: [
            'name' => $this->contactMessage->name,
            'body' => $this->contactMessage->reply,
            'question' => $this->contactMessage->message,
            'url' => route('home'),
            'button' => 'Visit '.setting('store_name'),
        ]);
    }
}
