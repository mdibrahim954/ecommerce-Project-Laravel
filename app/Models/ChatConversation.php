<?php

namespace App\Models;

use App\Enums\ChatSender;
use Database\Factories\ChatConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['chat_visitor_id', 'user_id', 'assigned_to', 'name', 'email', 'phone', 'status', 'preview', 'rating', 'visitor_typing_at', 'staff_typing_at', 'first_replied_at', 'last_message_at', 'closed_at'])]
class ChatConversation extends Model
{
    /** @use HasFactory<ChatConversationFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'user_id' => null, 'assigned_to' => null, 'email' => null, 'phone' => null, 'status' => 'open', 'preview' => null, 'rating' => null,
        'visitor_typing_at' => null, 'staff_typing_at' => null, 'first_replied_at' => null, 'last_message_at' => null, 'closed_at' => null,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'visitor_typing_at' => 'datetime',
            'staff_typing_at' => 'datetime',
            'first_replied_at' => 'datetime',
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /** @return BelongsTo<ChatVisitor, $this> */
    public function visitor(): BelongsTo
    {
        return $this->belongsTo(ChatVisitor::class, 'chat_visitor_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<ChatMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    /** @return HasMany<ChatMessage, $this> */
    public function unreadFromVisitor(): HasMany
    {
        return $this->messages()->where('sender', ChatSender::Visitor)->whereNull('read_at');
    }

    /** @return HasMany<ChatMessage, $this> */
    public function unreadFromStaff(): HasMany
    {
        return $this->messages()->where('sender', ChatSender::Staff)->whereNull('read_at');
    }
}
