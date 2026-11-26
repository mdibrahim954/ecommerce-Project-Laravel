<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['purchase_order_id', 'product_variant_id', 'name', 'sku', 'quantity', 'received', 'unit_cost'])]
class PurchaseItem extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['received' => 0];

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function outstanding(): int
    {
        return max(0, $this->quantity - $this->received);
    }
}
