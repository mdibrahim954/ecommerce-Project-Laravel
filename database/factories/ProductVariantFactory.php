<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => 'NSV-'.fake()->unique()->numerify('########'),
            'stock' => 10,
        ];
    }

    public function soldOut(): static
    {
        return $this->state(['stock' => 0]);
    }

    /**
     * Make the product variable and give this variation the named values.
     *
     * @param  array<string, string>  $options  attribute name => value name
     */
    public function withOptions(array $options): static
    {
        return $this->afterCreating(function (ProductVariant $variant) use ($options): void {
            $variant->product->update(['type' => 'variable']);

            foreach ($options as $attributeName => $valueName) {
                $attribute = ProductAttribute::query()->firstOrCreate(['product_id' => null, 'slug' => Str::slug($attributeName)], ['name' => $attributeName]);
                $value = $attribute->valueNamed($valueName);
                $variant->product->productAttributes()->syncWithoutDetaching([$attribute->id => ['is_variation' => true, 'is_visible' => true]]);
                $variant->product->attributeValues()->syncWithoutDetaching([$value->id]);
                $variant->values()->attach($value->id, ['product_attribute_id' => $attribute->id]);
            }

            $variant->unsetRelation('values');
        });
    }
}
