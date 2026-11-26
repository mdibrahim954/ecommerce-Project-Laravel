<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['product_id', 'product_image_id', 'sku', 'price', 'sale_price', 'cost', 'manage_stock', 'stock', 'low_stock_level', 'is_active', 'is_default', 'description', 'weight', 'sort_order'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    /** Stands in for "as many as you like" when stock is not counted. */
    public const int UNCOUNTED = 9999;

    /** @var array<string, mixed> */
    protected $attributes = [
        'product_image_id' => null, 'price' => null, 'sale_price' => null, 'cost' => null, 'low_stock_level' => null, 'manage_stock' => true, 'stock' => 0,
        'is_active' => true, 'is_default' => false, 'description' => null, 'weight' => null, 'sort_order' => 0,
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $variant) => $variant->product?->syncPricing());
        static::deleted(fn (self $variant) => $variant->product?->syncPricing());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['manage_stock' => 'boolean', 'is_active' => 'boolean', 'is_default' => 'boolean'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductImage, $this> */
    public function image(): BelongsTo
    {
        return $this->belongsTo(ProductImage::class, 'product_image_id');
    }

    /**
     * The chosen value for each attribute; an attribute without one accepts any value.
     *
     * @return BelongsToMany<ProductAttributeValue, $this>
     */
    public function values(): BelongsToMany
    {
        return $this->belongsToMany(ProductAttributeValue::class, 'attribute_value_variant')->withPivot('product_attribute_id');
    }

    /** @param Builder<ProductVariant> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function regularPrice(): int
    {
        return $this->price ?? $this->product->price;
    }

    /** A variation with its own price does not inherit the product's sale price. */
    public function salePrice(): ?int
    {
        return $this->sale_price ?? ($this->price === null ? $this->product->sale_price : null);
    }

    public function isOnSale(): bool
    {
        return $this->salePrice() !== null && $this->salePrice() < $this->regularPrice();
    }

    public function currentPrice(): int
    {
        return $this->isOnSale() ? (int) $this->salePrice() : $this->regularPrice();
    }

    public function discountPercent(): int
    {
        return $this->isOnSale() ? (int) round((1 - $this->currentPrice() / $this->regularPrice()) * 100) : 0;
    }

    public function isLow(): bool
    {
        return $this->manage_stock && $this->stock <= ($this->low_stock_level ?? (int) setting('low_stock_level'));
    }

    public function availableStock(): int
    {
        return match (true) {
            ! $this->is_active => 0,
            $this->manage_stock => $this->stock,
            default => self::UNCOUNTED,
        };
    }

    /** Value id for each attribute id. */
    public function optionMap(): array
    {
        return $this->values->mapWithKeys(fn (ProductAttributeValue $value): array => [$value->product_attribute_id => $value->id])->all();
    }

    /** For example "Size: M, Color: Red". */
    public function optionLabel(): string
    {
        return $this->values->loadMissing('attribute')->sortBy('attribute.sort_order')->map(fn (ProductAttributeValue $value): string => "{$value->attribute->name}: {$value->name}")->implode(', ');
    }

    public function imageUrl(int $width = 600): string
    {
        return $this->image?->url($width) ?? $this->product->imageUrl($width);
    }
}
