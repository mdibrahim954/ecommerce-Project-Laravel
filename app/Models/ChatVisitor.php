<?php

namespace App\Models;

use Database\Factories\ChatVisitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['token', 'user_id', 'ip_address', 'device', 'page_url', 'page_title', 'referrer', 'page_views', 'is_blocked', 'last_seen_at'])]
class ChatVisitor extends Model
{
    /** @use HasFactory<ChatVisitorFactory> */
    use HasFactory, MassPrunable;

    /** A visitor counts as on the site this long after their last sign of life. */
    public const int ONLINE_SECONDS = 70;

    /** @var array<string, mixed> */
    protected $attributes = ['page_views' => 0, 'is_blocked' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_blocked' => 'boolean', 'last_seen_at' => 'datetime'];
    }

    /**
     * Visitors who never chatted are forgotten after a month.
     *
     * @return Builder<ChatVisitor>
     */
    public function prunable(): Builder
    {
        return static::query()->where('is_blocked', false)->where('updated_at', '<', now()->subMonth())->whereDoesntHave('conversations');
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gt(now()->subSeconds(self::ONLINE_SECONDS));
    }

    /** @param Builder<ChatVisitor> $query */
    public function scopeOnline(Builder $query): void
    {
        $query->where('last_seen_at', '>', now()->subSeconds(self::ONLINE_SECONDS));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ChatConversation, $this> */
    public function conversations(): HasMany
    {
        return $this->hasMany(ChatConversation::class);
    }

    /** @return HasOne<ChatConversation, $this> */
    public function latestConversation(): HasOne
    {
        return $this->hasOne(ChatConversation::class)->latestOfMany();
    }
}
