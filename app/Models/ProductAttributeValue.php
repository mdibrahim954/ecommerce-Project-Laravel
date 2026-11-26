<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['product_attribute_id', 'name', 'slug', 'color_hex', 'image', 'sort_order'])]
class ProductAttributeValue extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['color_hex' => null, 'image' => null, 'sort_order' => 0];

    /** @return BelongsTo<ProductAttribute, $this> */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class, 'product_attribute_id');
    }

    /** @return BelongsToMany<ProductVariant, $this> */
    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(ProductVariant::class, 'attribute_value_variant');
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Media::url($this->image, 160) : null;
    }
}
