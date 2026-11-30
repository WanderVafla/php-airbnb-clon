<?php

namespace Database\Seeders;

use App\Models\Apartment;
use App\Models\Image;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;

class ApartmentSeeder extends Seeder
{
    /**
     * Seed apartments owned by a few regular users, each with a few images.
     */
    public function run(): void
    {
        $owners = User::where('role', UserRole::User)->inRandomOrder()->limit(4)->get();

        $apartments = Apartment::factory()
            ->count(12)
            ->recycle($owners)
            ->create();

        foreach ($apartments as $apartment) {
            Image::factory()
                ->count(fake()->numberBetween(1, 4))
                ->for($apartment)
                ->create();
        }
    }
}
