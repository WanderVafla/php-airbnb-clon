<?php

namespace Database\Seeders;

use App\Models\Apartment;
use App\Models\Image;
use App\Models\User;
use App\UserRole;
use Database\Seeders\Support\PlaceholderPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ApartmentSeeder extends Seeder
{
    /**
     * The size of the sample photos, larger than the minimum of the apartment form.
     */
    private const int PHOTO_WIDTH = 1200;

    private const int PHOTO_HEIGHT = 800;

    /**
     * Seed apartments owned by a few regular users, each with a few photos.
     * Each photo is a real placeholder file in the apartment's folder on the photos disk,
     * so the list and the details page show it.
     */
    public function run(PlaceholderPhoto $placeholderPhoto): void
    {
        $owners = User::where('role', UserRole::User)->inRandomOrder()->limit(4)->get();

        $apartments = Apartment::factory()
            ->count(12)
            ->recycle($owners)
            ->create();

        $photosDisk = Storage::disk(Apartment::photosDisk());
        $photoNumber = 0;

        foreach ($apartments as $apartment) {
            foreach (range(1, fake()->numberBetween(1, 4)) as $ignored) {
                $path = $apartment->photosDirectory().'/'.Str::uuid().'.jpg';
                $photosDisk->put($path, $placeholderPhoto->jpeg(self::PHOTO_WIDTH, self::PHOTO_HEIGHT, $photoNumber++));

                Image::factory()->for($apartment)->create(['path' => $path]);
            }
        }
    }
}
