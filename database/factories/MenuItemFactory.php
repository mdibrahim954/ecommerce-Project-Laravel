<?php

namespace Database\Factories;

use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => ucfirst(fake()->unique()->word()),
            'type' => 'custom',
            'url' => '/shop',
            'sort_order' => 0,
        ];
    }

    public function mega(): static
    {
        return $this->state(['layout' => 'mega']);
    }
}
