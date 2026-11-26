<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Support\Media;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable(['category_id', 'type', 'name', 'slug', 'sku', 'short_description', 'description', 'fabric', 'care', 'size_chart', 'price', 'sale_price', 'is_active', 'is_featured', 'is_new', 'meta_title', 'meta_description'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasUniqueSlug, SoftDeletes;

    public const array TYPES = ['simple' => 'Simple product', 'variable' => 'Variable product'];

    /** @var array<string, mixed> */
    protected $attributes = ['type' => 'simple', 'vendor_id' => null, 'approval' => 'approved', 'approval_note' => null, 'sale_price' => null, 'min_price' => 0, 'max_price' => 0, 'regular_price' => 0, 'discount_percent' => 0];

    protected static function booted(): void
    {
        static::saved(fn (self $product) => $product->syncPricing());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size_chart' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_new' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isVariable(): bool
    {
        return $this->type === 'variable';
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id')->chaperone();
    }

    /**
     * Attributes this product uses, shared and its own.
     *
     * @return BelongsToMany<ProductAttribute, $this>
     */
    public function productAttributes(): BelongsToMany
    {
        return $this->belongsToMany(ProductAttribute::class, 'attribute_product')
            ->withPivot(['is_variation', 'is_visible', 'sort_order'])
            ->orderByPivot('sort_order');
    }

    /**
     * Values offered for those attributes.
     *
     * @return BelongsToMany<ProductAttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(ProductAttributeValue::class, 'attribute_value_product')
            ->orderBy('product_attribute_values.sort_order')
            ->orderBy('product_attribute_values.id');
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return HasMany<Review, $this> */
    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('is_approved', true);
    }

    /** @param Builder<Product> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)
            ->where('approval', 'approved')
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->where(function (Builder $seller): void {
                $seller->whereNull('vendor_id');

                if (setting('marketplace_enabled') === '1') {
                    $seller->orWhereHas('vendor', fn (Builder $vendor) => $vendor->approved());
                }
            });
    }

    /** Whether shoppers can see and buy this product. */
    public function isVisible(): bool
    {
        return static::query()->active()->whereKey($this->id)->exists();
    }

    /** @param Builder<Product> $query */
    public function scopeOnSale(Builder $query): void
    {
        $query->where('discount_percent', '>', 0);
    }

    /** @param Builder<Product> $query */
    public function scopeForCard(Builder $query): void
    {
        $query->with(['images', 'variants.values', 'category', 'productAttributes', 'attributeValues', 'vendor']);
    }

    /** Refresh the stored price range used for sorting, filtering and cards. */
    public function syncPricing(): void
    {
        if (! $this->exists) {
            return;
        }

        $variants = $this->variants()->active()->get()->each(fn (ProductVariant $variant) => $variant->setRelation('product', $this));
        $default = new ProductVariant;
        $default->setRelation('product', $this);
        $priced = $variants->isEmpty() ? collect([$default]) : $variants;
        $cheapest = $priced->sortBy(fn (ProductVariant $variant): int => $variant->currentPrice())->first();

        $this->forceFill([
            'min_price' => $cheapest->currentPrice(),
            'max_price' => $priced->max(fn (ProductVariant $variant): int => $variant->currentPrice()),
            'regular_price' => $cheapest->regularPrice(),
            'discount_percent' => $priced->max(fn (ProductVariant $variant): int => $variant->discountPercent()),
        ]);

        if ($this->isDirty(['min_price', 'max_price', 'regular_price', 'discount_percent'])) {
            $this->saveQuietly();
        }
    }

    public function isOnSale(): bool
    {
        return $this->discount_percent > 0;
    }

    public function hasPriceRange(): bool
    {
        return $this->min_price !== $this->max_price;
    }

    /** The lowest price somebody can pay. */
    public function currentPrice(): int
    {
        return $this->min_price;
    }

    public function discountPercent(): int
    {
        return $this->discount_percent;
    }

    public function priceLabel(): string
    {
        return $this->hasPriceRange() ? money($this->min_price).' – '.money($this->max_price) : money($this->min_price);
    }

    public function isInStock(): bool
    {
        return $this->variants->contains(fn (ProductVariant $variant): bool => $variant->availableStock() > 0);
    }

    public function imageUrl(int $width = 600): string
    {
        return Media::url($this->images->first()?->path, $width);
    }

    /**
     * Values of this product for one attribute, in order.
     *
     * @return Collection<int, ProductAttributeValue>
     */
    public function valuesOf(ProductAttribute $attribute): Collection
    {
        return $this->attributeValues->where('product_attribute_id', $attribute->id)->values();
    }

    /**
     * What shoppers must choose before buying.
     *
     * @return Collection<int, array{attribute: ProductAttribute, values: Collection<int, ProductAttributeValue>}>
     */
    public function optionGroups(): Collection
    {
        if (! $this->isVariable()) {
            return collect();
        }

        return $this->productAttributes
            ->filter(fn (ProductAttribute $attribute): bool => (bool) $attribute->pivot->is_variation)
            ->map(fn (ProductAttribute $attribute): array => ['attribute' => $attribute, 'values' => $this->valuesOf($attribute)])
            ->filter(fn (array $group): bool => $group['values']->isNotEmpty())
            ->values();
    }

    /**
     * Attributes listed under "Additional information".
     *
     * @return Collection<string, string>
     */
    public function visibleDetails(): Collection
    {
        return $this->productAttributes
            ->filter(fn (ProductAttribute $attribute): bool => (bool) $attribute->pivot->is_visible)
            ->mapWithKeys(fn (ProductAttribute $attribute): array => [$attribute->name => $this->valuesOf($attribute)->pluck('name')->implode(', ')])
            ->filter();
    }

    /**
     * Quick choices for a product card: one attribute, its values and, where nothing else is left to choose, the variant to add.
     *
     * @return array{attribute: ProductAttribute, choices: Collection<int, array{value: ProductAttributeValue, in_stock: bool, variant_id: ?int}>}|null
     */
    public function cardChoices(): ?array
    {
        $groups = $this->optionGroups();
        $group = $groups->first(fn (array $group): bool => $group['attribute']->type !== 'color') ?? $groups->first();

        if ($group === null) {
            return null;
        }

        $hasMoreToChoose = $groups->contains(fn (array $other): bool => $other['attribute']->isNot($group['attribute']) && $other['values']->count() > 1);

        return [
            'attribute' => $group['attribute'],
            'choices' => $group['values']->map(function (ProductAttributeValue $value) use ($group, $groups, $hasMoreToChoose): array {
                $matching = $this->variants->filter(function (ProductVariant $variant) use ($value, $group): bool {
                    return $variant->availableStock() > 0 && in_array($variant->optionMap()[$group['attribute']->id] ?? $value->id, [$value->id], true);
                });
                $variant = $matching->first();
                $isComplete = $variant !== null && count($variant->optionMap()) === $groups->count();

                return ['value' => $value, 'in_stock' => $variant !== null, 'variant_id' => $isComplete && ! $hasMoreToChoose ? $variant->id : null];
            }),
        ];
    }
}
