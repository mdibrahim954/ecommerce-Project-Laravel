<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Something a product can differ by, such as size, color or material. Attributes with a product_id belong to that product only. */
#[Fillable(['product_id', 'name', 'slug', 'type', 'is_filterable', 'sort_order'])]
class ProductAttribute extends Model
{
    /** How shoppers pick a value on the product page. */
    public const array TYPES = ['button' => 'Buttons', 'color' => 'Color swatches', 'image' => 'Picture swatches', 'select' => 'Drop-down list'];

    /** @var array<string, mixed> */
    protected $attributes = ['product_id' => null, 'type' => 'button', 'is_filterable' => true, 'sort_order' => 0];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_filterable' => 'boolean'];
    }

    /** @return HasMany<ProductAttributeValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'attribute_product');
    }

    /** @param Builder<ProductAttribute> $query */
    public function scopeShared(Builder $query): void
    {
        $query->whereNull('product_id')->orderBy('sort_order')->orderBy('name');
    }

    public function isShared(): bool
    {
        return $this->product_id === null;
    }

    /** The value with the given name, created when it is new. */
    public function valueNamed(string $name): ProductAttributeValue
    {
        $name = trim($name);
        $existing = $this->values()->get()->first(fn (ProductAttributeValue $value): bool => mb_strtolower($value->name) === mb_strtolower($name));

        return $existing ?? $this->values()->create([
            'name' => $name,
            'slug' => $this->uniqueValueSlug($name),
            'sort_order' => (int) $this->values()->max('sort_order') + 1,
        ]);
    }

    public function uniqueValueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: Str::lower(Str::random(6));
        $slug = $base;
        $suffix = 2;

        while (ProductAttributeValue::query()->where('product_attribute_id', $this->id)->where('slug', $slug)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** A slug no other shared attribute uses. */
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: Str::lower(Str::random(6));
        $slug = $base;
        $suffix = 2;

        while (static::query()->whereNull('product_id')->where('slug', $slug)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
