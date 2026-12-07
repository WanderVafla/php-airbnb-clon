<?php

namespace Database\Factories;

use App\Models\Apartment;
use App\Models\Image;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Image>
 */
class ImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'apartment_id' => Apartment::factory(),
            'path' => config('apartments.photos.directory').'/'.fake()->uuid().'.jpg',
        ];
    }
}
