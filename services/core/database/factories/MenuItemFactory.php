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
     * @return array<model-property<MenuItem>, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'label' => fake()->words(2, true),
            'icon' => null,
            'route_name' => fake()->unique()->slug(),
            'url' => null,
            'sort_order' => fake()->numberBetween(0, 100),
            'permission' => null,
            'requires_auth' => true,
        ];
    }
}
