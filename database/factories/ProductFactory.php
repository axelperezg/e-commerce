<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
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
        return [
            'company_id' => Company::factory(),
            'name' => fake()->productName(),
            'description' => fake()->optional()->paragraph(),
            'price' => fake()->randomFloat(2, 10, 1000),
            'sku' => fake()->unique()->regexify('[A-Z]{3}-[0-9]{4}'),
            'stock' => fake()->numberBetween(0, 100),
            'whatsapp_product_id' => null,
            'last_synced_at' => null,
            'sync_status' => null,
            'sync_error_message' => null,
        ];
    }
}
