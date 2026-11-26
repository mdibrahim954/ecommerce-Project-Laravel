<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['number', 'supplier_id', 'user_id', 'status', 'expected_on', 'note', 'received_at'])]
class PurchaseOrder extends Model
{
    public const array STATUSES = ['ordered' => 'Ordered', 'partial' => 'Partly received', 'received' => 'Received', 'cancelled' => 'Cancelled'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['expected_on' => 'date', 'received_at' => 'datetime'];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['ordered', 'partial'], true);
    }

    public function tone(): string
    {
        return match ($this->status) {
            'received' => 'green',
            'partial' => 'blue',
            'cancelled' => 'red',
            default => 'amber',
        };
    }

    public function total(): int
    {
        return (int) $this->items->sum(fn (PurchaseItem $item): int => $item->quantity * $item->unit_cost);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PurchaseItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class)->orderBy('id');
    }
}
