<?php

namespace App\Models;

use App\Enums\ChatSender;
use Database\Factories\ChatMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['chat_conversation_id', 'user_id', 'sender', 'sender_name', 'body', 'attachment', 'read_at'])]
class ChatMessage extends Model
{
    /** @use HasFactory<ChatMessageFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['user_id' => null, 'sender_name' => null, 'body' => null, 'attachment' => null, 'read_at' => null];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sender' => ChatSender::class, 'read_at' => 'datetime'];
    }

    /** @return BelongsTo<ChatConversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
