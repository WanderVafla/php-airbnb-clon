<?php

namespace Database\Factories;

use App\BookingStatus;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = Carbon::instance(fake()->dateTimeBetween('-2 months', '+3 months'))->startOfDay();
        $endDate = $startDate->copy()->addDays(fake()->numberBetween(1, 14));

        return [
            'user_id' => User::factory(),
            'apartment_id' => Apartment::factory(),
            'status' => fake()->randomElement(BookingStatus::cases()),
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }
}
