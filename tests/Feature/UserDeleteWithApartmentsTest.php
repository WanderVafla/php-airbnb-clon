<?php

use App\BookingStatus;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\Image;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Create an apartment of the owner with one image and one photo file in its photo folder.
 */
function apartmentWithPhoto(User $owner): Apartment
{
    $apartment = Apartment::factory()->for($owner, 'owner')->create();
    Image::factory()->for($apartment)->create();
    Storage::disk(Apartment::photosDisk())->put($apartment->photosDirectory().'/photo.jpg', 'photo');

    return $apartment;
}

/**
 * Create a booking of the guest in the apartment from $start to $end days from today.
 */
function stayOf(User $guest, Apartment $apartment, int $start, int $end): Booking
{
    return Booking::factory()->for($guest)->for($apartment)->create([
        'status' => BookingStatus::Confirmed,
        'start_date' => today()->addDays($start),
        'end_date' => today()->addDays($end),
    ]);
}

/**
 * Create another owner's apartment with a photo and another guest's booking in it:
 * data that must stay when the user is deleted.
 *
 * @return array{apartment: Apartment, booking: Booking}
 */
function othersData(): array
{
    $apartment = apartmentWithPhoto(User::factory()->create());

    return ['apartment' => $apartment, 'booking' => stayOf(User::factory()->create(), $apartment, 5, 8)];
}

test('it deletes the user with their bookings and their apartments, photos included', function (int $ownBookings, int $apartments, bool $guestsInApartments) {
    Storage::fake(Apartment::photosDisk());
    $user = User::factory()->create();
    $others = othersData();

    /** @var list<Model> $deleted */
    $deleted = [];
    $photoFolders = [];

    for ($i = 0; $i < $ownBookings; $i++) {
        $deleted[] = stayOf($user, $others['apartment'], 20 + $i * 5, 22 + $i * 5);
    }

    for ($i = 0; $i < $apartments; $i++) {
        $apartment = apartmentWithPhoto($user);
        array_push($deleted, $apartment, $apartment->address, ...$apartment->images);
        $photoFolders[] = $apartment->photosDirectory();

        if ($guestsInApartments) {
            $deleted[] = stayOf(User::factory()->create(), $apartment, -10, -5);
            $deleted[] = stayOf(User::factory()->create(), $apartment, 10, 13);
        }
    }

    $user->deleteWithApartments();

    $this->assertModelMissing($user);
    foreach ($deleted as $model) {
        $this->assertModelMissing($model);
    }
    foreach ($photoFolders as $folder) {
        Storage::disk(Apartment::photosDisk())->assertMissing($folder);
    }

    $this->assertModelExists($others['apartment']);
    $this->assertModelExists($others['apartment']->address);
    $this->assertModelExists($others['booking']);
    Storage::disk(Apartment::photosDisk())->assertExists($others['apartment']->photosDirectory().'/photo.jpg');
})->with([
    'nothing but the user' => [0, 0, false],
    'only their own bookings' => [2, 0, false],
    'only apartments, with a past and an upcoming guest stay' => [0, 1, true],
    'bookings and two apartments with guests' => [1, 2, true],
]);

test('when the delete fails, nothing is deleted and the photos stay', function () {
    Storage::fake(Apartment::photosDisk());
    $user = User::factory()->create();
    $others = othersData();
    $ownBooking = stayOf($user, $others['apartment'], 20, 22);
    $apartment = apartmentWithPhoto($user);
    $guestBooking = stayOf(User::factory()->create(), $apartment, 10, 13);
    User::deleting(fn () => throw new RuntimeException('delete failed'));

    expect(fn () => $user->deleteWithApartments())->toThrow(RuntimeException::class, 'delete failed');

    $this->assertModelExists($user);
    $this->assertModelExists($ownBooking);
    $this->assertModelExists($apartment);
    $this->assertModelExists($apartment->address);
    $this->assertModelExists($guestBooking);
    Storage::disk(Apartment::photosDisk())->assertExists($apartment->photosDirectory().'/photo.jpg');
});
