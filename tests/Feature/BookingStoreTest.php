<?php

use App\BookingStatus;
use App\FlashType;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Get the Y-m-d date that is the given number of days after today.
 */
function daysFromToday(int $days): string
{
    return today()->addDays($days)->toDateString();
}

test('a signed-in user books an apartment for free dates', function () {
    $user = User::factory()->create();
    $apartment = Apartment::factory()->create(['price_per_night' => 120.5]);

    $this->actingAs($user)
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday(10),
            'end_date' => daysFromToday(13),
        ])
        ->assertRedirect(route('apartments.show', $apartment))
        ->assertSessionHas(FlashType::Success->value);

    $booking = Booking::sole();
    expect($booking->user_id)->toBe($user->id)
        ->and($booking->apartment_id)->toBe($apartment->id)
        ->and($booking->status)->toBe(BookingStatus::Pending)
        ->and($booking->start_date->toDateString())->toBe(daysFromToday(10))
        ->and($booking->end_date->toDateString())->toBe(daysFromToday(13))
        ->and($booking->total_price)->toBe('361.50');
});

test('a guest cannot book and is sent to the login page', function () {
    $apartment = Apartment::factory()->create();

    $this->post(route('apartments.bookings.store', $apartment), [
        'start_date' => daysFromToday(10),
        'end_date' => daysFromToday(13),
    ])->assertRedirect(route('login'));

    expect(Booking::count())->toBe(0);
});

test('the owner cannot book their own apartment', function () {
    $owner = User::factory()->create();
    $apartment = Apartment::factory()->for($owner, 'owner')->create();

    $this->actingAs($owner)
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday(10),
            'end_date' => daysFromToday(13),
        ])
        ->assertRedirect(route('apartments.show', $apartment))
        ->assertSessionHas(FlashType::Error->value, 'You cannot book your own apartment.');

    expect(Booking::count())->toBe(0);
});

test('dates that share a night with a confirmed booking are refused', function (BookingStatus $status, int $start, int $end) {
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => $status,
        'start_date' => daysFromToday(10),
        'end_date' => daysFromToday(15),
    ]);
    $bookingPage = route('apartments.bookings.create', $apartment);

    $this->actingAs(User::factory()->create())
        ->from($bookingPage)
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday($start),
            'end_date' => daysFromToday($end),
        ])
        ->assertRedirect($bookingPage)
        ->assertSessionHasErrors(['start_date' => __('bookings.errors.unavailable', [
            'start' => today()->addDays(10)->format('j M Y'),
            'end' => today()->addDays(15)->format('j M Y'),
        ])]);

    expect(Booking::count())->toBe(1);
})->with([
    'confirmed, same dates' => [BookingStatus::Confirmed, 10, 15],
    'confirmed, inside' => [BookingStatus::Confirmed, 11, 13],
    'confirmed, covers it' => [BookingStatus::Confirmed, 8, 17],
    'confirmed, ends inside' => [BookingStatus::Confirmed, 8, 11],
    'confirmed, starts inside' => [BookingStatus::Confirmed, 14, 17],
]);

test('dates that share no night with a booking that blocks them are accepted', function (BookingStatus $status, int $start, int $end) {
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => $status,
        'start_date' => daysFromToday(10),
        'end_date' => daysFromToday(15),
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday($start),
            'end_date' => daysFromToday($end),
        ])
        ->assertRedirect(route('apartments.show', $apartment))
        ->assertSessionHasNoErrors();

    expect(Booking::count())->toBe(2);
})->with([
    'leaves on the arrival day' => [BookingStatus::Confirmed, 7, 10],
    'arrives on the departure day' => [BookingStatus::Confirmed, 15, 18],
    'overlaps a cancelled booking' => [BookingStatus::Cancelled, 11, 13],
    'overlaps a pending booking of another user' => [BookingStatus::Pending, 11, 13],
]);

test('dates that share a night with a pending booking of the same user are refused', function () {
    $user = User::factory()->create();
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->for($user)->create([
        'status' => BookingStatus::Pending,
        'start_date' => daysFromToday(10),
        'end_date' => daysFromToday(15),
    ]);

    $this->actingAs($user)
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday(12),
            'end_date' => daysFromToday(14),
        ])
        ->assertSessionHasErrors('start_date');

    expect(Booking::count())->toBe(1);
});

test('a booking of another apartment does not block the dates', function () {
    $apartment = Apartment::factory()->create();
    Booking::factory()->create([
        'status' => BookingStatus::Confirmed,
        'start_date' => daysFromToday(10),
        'end_date' => daysFromToday(15),
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday(10),
            'end_date' => daysFromToday(15),
        ])
        ->assertSessionHasNoErrors();

    expect($apartment->bookings()->count())->toBe(1);
});

test('invalid dates are refused', function (array $dates, string $field) {
    $apartment = Apartment::factory()->create(['price_per_night' => 100]);

    $this->actingAs(User::factory()->create())
        ->post(route('apartments.bookings.store', $apartment), $dates)
        ->assertSessionHasErrors($field);

    expect(Booking::count())->toBe(0);
})->with([
    'no check-in' => [fn () => ['end_date' => daysFromToday(3)], 'start_date'],
    'no check-out' => [fn () => ['start_date' => daysFromToday(1)], 'end_date'],
    'check-in in the past' => [fn () => ['start_date' => daysFromToday(-1), 'end_date' => daysFromToday(3)], 'start_date'],
    'check-out before check-in' => [fn () => ['start_date' => daysFromToday(5), 'end_date' => daysFromToday(2)], 'end_date'],
    'same day' => [fn () => ['start_date' => daysFromToday(5), 'end_date' => daysFromToday(5)], 'end_date'],
    'not a date' => [fn () => ['start_date' => 'abc', 'end_date' => daysFromToday(3)], 'start_date'],
    'day that does not exist' => [fn () => ['start_date' => '2027-02-31', 'end_date' => '2027-03-05'], 'start_date'],
    'sent as a list' => [fn () => ['start_date' => [daysFromToday(1)], 'end_date' => daysFromToday(3)], 'start_date'],
    'too many nights' => [fn () => ['start_date' => daysFromToday(1), 'end_date' => daysFromToday(1 + config('bookings.max_nights') + 1)], 'end_date'],
]);

test('a stay whose total does not fit in the database is refused', function () {
    $apartment = Apartment::factory()->create(['price_per_night' => 99999999]);

    $this->actingAs(User::factory()->create())
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday(1),
            'end_date' => daysFromToday(3),
        ])
        ->assertSessionHasErrors(['end_date' => 'The total price of this stay is too high. Choose fewer nights.']);

    expect(Booking::count())->toBe(0);
});

test('dates refused because they are taken show the error and a fresh calendar', function () {
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => BookingStatus::Confirmed,
        'start_date' => daysFromToday(10),
        'end_date' => daysFromToday(15),
    ]);
    $bookingPage = route('apartments.bookings.create', $apartment);

    $this->actingAs(User::factory()->create())
        ->from($bookingPage)
        ->followingRedirects()
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday(12),
            'end_date' => daysFromToday(14),
        ])
        ->assertOk()
        ->assertSee(['No booking was created.', 'This apartment is already booked from', 'Choose your check-in day']);
});

test('dates refused for another reason stay chosen', function () {
    $apartment = Apartment::factory()->create(['price_per_night' => 99999999]);
    $bookingPage = route('apartments.bookings.create', $apartment);

    $this->actingAs(User::factory()->create())
        ->from($bookingPage)
        ->followingRedirects()
        ->post(route('apartments.bookings.store', $apartment), [
            'start_date' => daysFromToday(1),
            'end_date' => daysFromToday(3),
        ])
        ->assertOk()
        ->assertSee(['No booking was created.', 'The total price of this stay is too high.'])
        ->assertSee('name="start_date" value="'.daysFromToday(1).'"', escape: false);
});

test('the booking form sends the chosen dates to the store route with a CSRF token', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'start_date' => daysFromToday(10), 'end_date' => daysFromToday(13)]))
        ->assertOk()
        ->assertSeeInOrder([
            'method="POST" action="'.route('apartments.bookings.store', $apartment).'"',
            'name="_token"',
            'name="start_date" value="'.daysFromToday(10).'"',
            'name="end_date" value="'.daysFromToday(13).'"',
            'Confirm booking',
        ], escape: false);
});

test('the error messages name the dates "check-in date" and "check-out date"', function (array $dates, string $field, string $message) {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('apartments.bookings.store', $apartment), $dates)
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'no check-in' => [fn () => ['end_date' => daysFromToday(3)], 'start_date', 'The check-in date field is required.'],
    'no check-out' => [fn () => ['start_date' => daysFromToday(1)], 'end_date', 'The check-out date field is required.'],
    'check-in that is not a date' => [fn () => ['start_date' => 'abc', 'end_date' => daysFromToday(3)], 'start_date', 'The check-in date field must match the format Y-m-d.'],
]);
