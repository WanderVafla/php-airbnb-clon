<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Apartment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Apartment>
 */
class ApartmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'address_id' => Address::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraphs(2, true),
            'rooms' => fake()->numberBetween(1, 6),
            'price_per_night' => fake()->randomFloat(2, 30, 500),
        ];
    }
}
