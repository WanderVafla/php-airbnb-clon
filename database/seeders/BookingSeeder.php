<?php

namespace Database\Seeders;

use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    /**
     * Seed one to three non-overlapping bookings for every apartment, never by its owner.
     */
    public function run(): void
    {
        $users = User::where('role', UserRole::User)->get();

        foreach (Apartment::all() as $apartment) {
            $guests = $users->where('id', '!=', $apartment->owner_id);
            $nextFreeDate = now()->subMonth()->startOfDay();

            foreach (range(1, fake()->numberBetween(1, 3)) as $ignored) {
                $startDate = $nextFreeDate->copy()->addDays(fake()->numberBetween(0, 10));
                $endDate = $startDate->copy()->addDays(fake()->numberBetween(1, 14));

                Booking::factory()->create([
                    'user_id' => $guests->random()->id,
                    'apartment_id' => $apartment->id,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ]);

                $nextFreeDate = $endDate;
            }
        }
    }
}
