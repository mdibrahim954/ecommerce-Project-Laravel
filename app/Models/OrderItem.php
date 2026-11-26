<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'product_id', 'product_variant_id', 'vendor_id', 'vendor_order_id', 'product_name', 'sku', 'options', 'image', 'price', 'quantity', 'total', 'commission_rate', 'commission', 'cost'])]
class OrderItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function imageUrl(int $width = 160): string
    {
        return Media::url($this->image, $width);
    }

    public function optionLabel(): string
    {
        return collect($this->options)->map(fn (array $option): string => "{$option['name']}: {$option['value']}")->implode(', ');
    }
}
