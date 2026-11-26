<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The part of an order that one vendor prepares and ships. */
#[Fillable(['number', 'order_id', 'vendor_id', 'status', 'subtotal', 'commission', 'earning', 'courier', 'tracking_number', 'settled_at'])]
class VendorOrder extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending', 'courier' => null, 'tracking_number' => null, 'settled_at' => null];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'settled_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function canBeUpdatedByVendor(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing], true);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
