<?php

namespace App\Mail;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ChatReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ChatConversation $conversation, public ChatMessage $reply) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We replied to your message at '.setting('store_name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reply', with: [
            'name' => $this->conversation->name,
            'body' => $this->reply->body ?? 'We sent you a photo.',
            'question' => null,
            'url' => route('home').'?chat=open',
            'button' => 'Continue the chat',
        ]);
    }
}
