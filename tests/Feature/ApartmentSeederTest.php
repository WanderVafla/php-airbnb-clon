<?php

use App\Models\Apartment;
use App\Models\Image;
use App\Models\User;
use Database\Seeders\ApartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('every seeded image has a photo file in the folder of its apartment', function () {
    $disk = Storage::fake(Apartment::photosDisk());
    User::factory()->count(4)->create();

    $this->seed(ApartmentSeeder::class);

    $images = Image::with('apartment')->get();
    expect($images)->not->toBeEmpty();

    foreach ($images as $image) {
        $disk->assertExists($image->path);
        expect($image->path)->toStartWith($image->apartment->photosDirectory().'/');
    }
});

test('every seeded photo is a JPEG the apartment form would accept', function () {
    $disk = Storage::fake(Apartment::photosDisk());
    User::factory()->count(4)->create();

    $this->seed(ApartmentSeeder::class);

    foreach (Image::all() as $image) {
        [$width, $height, $type] = getimagesizefromstring($disk->get($image->path));

        expect($type)->toBe(IMAGETYPE_JPEG)
            ->and($width)->toBeGreaterThanOrEqual(config('apartments.photos.min_width'))
            ->and($height)->toBeGreaterThanOrEqual(config('apartments.photos.min_height'));
    }
});
