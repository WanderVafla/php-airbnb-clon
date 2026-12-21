<?php

use App\BookingStatus;
use App\FlashType;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Create a booking of the apartment from $start to $end days from today.
 */
function apartmentBooking(Apartment $apartment, BookingStatus $status, int $start, int $end): Booking
{
    return Booking::factory()->for($apartment)->create([
        'status' => $status,
        'start_date' => today()->addDays($start),
        'end_date' => today()->addDays($end),
    ]);
}

test('the owner and an admin delete the apartment with its photos, address and past bookings', function (Closure $viewer) {
    Storage::fake(Apartment::photosDisk());
    $apartment = Apartment::factory()->create();
    $address = $apartment->address;
    $image = Image::factory()->for($apartment)->create();
    $photoPath = $apartment->photosDirectory().'/photo.jpg';
    Storage::disk(Apartment::photosDisk())->put($photoPath, 'photo');
    $pastBooking = apartmentBooking($apartment, BookingStatus::Confirmed, -10, -5);
    $cancelledBooking = apartmentBooking($apartment, BookingStatus::Cancelled, 10, 13);

    $this->actingAs($viewer($apartment))
        ->delete(route('apartments.destroy', $apartment), ['confirm' => '1'])
        ->assertRedirect(route('apartments.index'))
        ->assertSessionHas(FlashType::Success->value, __('apartments.deleted'));

    $this->assertModelMissing($apartment);
    $this->assertModelMissing($address);
    $this->assertModelMissing($image);
    $this->assertModelMissing($pastBooking);
    $this->assertModelMissing($cancelledBooking);
    Storage::disk(Apartment::photosDisk())->assertMissing($photoPath);
})->with([
    'the owner' => fn (Apartment $apartment): User => $apartment->owner,
    'an admin' => fn (): User => User::factory()->admin()->create(),
]);

test('an apartment with an upcoming booking is not deleted', function (BookingStatus $status, int $start, int $end) {
    $apartment = Apartment::factory()->create();
    $booking = apartmentBooking($apartment, $status, $start, $end);

    $this->actingAs($apartment->owner)
        ->delete(route('apartments.destroy', $apartment), ['confirm' => '1'])
        ->assertRedirect(route('apartments.show', $apartment))
        ->assertSessionHas(FlashType::Error->value, __('apartments.errors.has_upcoming_bookings'));

    $this->assertModelExists($apartment);
    $this->assertModelExists($booking);
})->with([
    'pending, in the future' => [BookingStatus::Pending, 10, 13],
    'confirmed, in the future' => [BookingStatus::Confirmed, 10, 13],
    'confirmed, in progress' => [BookingStatus::Confirmed, -1, 2],
]);

test('another user cannot delete the apartment', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('apartments.destroy', $apartment), ['confirm' => '1'])
        ->assertForbidden();

    $this->assertModelExists($apartment);
});

test('a guest is sent to the login page', function () {
    $apartment = Apartment::factory()->create();

    $this->delete(route('apartments.destroy', $apartment), ['confirm' => '1'])
        ->assertRedirect(route('login'));

    $this->assertModelExists($apartment);
});

test('the owner and an admin go back to the dialog with an error when the box is not ticked', function (Closure $viewer) {
    $apartment = Apartment::factory()->create();
    $dialogUrl = route('apartments.show', [$apartment, 'show' => 'delete']);

    $this->actingAs($viewer($apartment))
        ->from($dialogUrl)
        ->delete(route('apartments.destroy', $apartment))
        ->assertRedirect($dialogUrl)
        ->assertSessionHasErrors('confirm');

    $this->assertModelExists($apartment);
})->with([
    'the owner' => fn (Apartment $apartment): User => $apartment->owner,
    'an admin' => fn (): User => User::factory()->admin()->create(),
]);

test('the dialog asks to tick the box when the confirmation is not accepted', function (array $form) {
    $apartment = Apartment::factory()->create();

    $this->actingAs($apartment->owner)
        ->from(route('apartments.show', [$apartment, 'show' => 'delete']))
        ->delete(route('apartments.destroy', $apartment), $form)
        ->assertSessionHasErrors(['confirm' => 'Tick the box to confirm.']);

    $this->assertModelExists($apartment);
})->with([
    'no box' => [[]],
    'empty' => [['confirm' => '']],
    'null' => [['confirm' => null]],
    'zero' => [['confirm' => '0']],
    'no' => [['confirm' => 'no']],
    'random text' => [['confirm' => 'delete it']],
    'a list' => [['confirm' => ['1']]],
]);
