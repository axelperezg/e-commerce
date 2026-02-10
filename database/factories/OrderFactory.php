<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'street_address' => fake()->streetAddress(),
            'neighborhood' => fake()->words(2, true),
            'postal_code' => fake()->postcode(),
            'location_reference' => fake()->optional()->sentence(),
            'status' => OrderStatus::Pending,
            'total' => fake()->randomFloat(2, 50, 5000),
        ];
    }
}
