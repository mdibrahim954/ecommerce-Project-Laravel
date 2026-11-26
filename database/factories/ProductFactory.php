<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'sku' => 'NS-'.fake()->unique()->numerify('######'),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price' => 1000,
            'sale_price' => null,
            'is_active' => true,
            'is_featured' => false,
            'is_new' => false,
        ];
    }

    public function onSale(int $salePrice = 800): static
    {
        return $this->state(['sale_price' => $salePrice]);
    }

    public function hidden(): static
    {
        return $this->state(['is_active' => false]);
    }
}
