<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cart_id', 'product_variant_id', 'quantity', 'options', 'options_key'])]
class CartItem extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['options_key' => ''];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function lineTotal(): int
    {
        return $this->variant->currentPrice() * $this->quantity;
    }

    public function optionLabel(): string
    {
        return collect($this->options)->map(fn (array $option): string => "{$option['name']}: {$option['value']}")->implode(', ');
    }

    /** Product name with the chosen options, for messages. */
    public function fullName(): string
    {
        return $this->variant->product->name.($this->optionLabel() === '' ? '' : ' ('.collect($this->options)->pluck('value')->implode(', ').')');
    }
}
