<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->words(3, true), 'category_id' => Category::factory(), 'sku' => fake()->unique()->bothify('SF-########'), 'sale_price' => fake()->numberBetween(10, 5000), 'reorder_point' => 5];
    }
}
