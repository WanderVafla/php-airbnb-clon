<?php

use App\BookingStatus;
use App\FlashType;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Create a booking of the given status that starts $start days from today and lasts 3 nights.
 */
function bookingStartingIn(int $start, BookingStatus $status = BookingStatus::Pending): Booking
{
    return Booking::factory()->create([
        'status' => $status,
        'start_date' => today()->addDays($start),
        'end_date' => today()->addDays($start + 3),
    ]);
}

test('a user cancels their pending booking and the dates are free again', function () {
    $booking = bookingStartingIn(10);
    $dates = today()->addDays(10)->format('j M Y').' → '.today()->addDays(13)->format('j M Y');

    $this->actingAs($booking->user)
        ->patch(route('bookings.cancel', $booking))
        ->assertRedirect(route('apartments.show', $booking->apartment_id))
        ->assertSessionHas(FlashType::Success->value, __('bookings.cancelled', [
            'start' => today()->addDays(10)->format('j M Y'),
            'end' => today()->addDays(13)->format('j M Y'),
        ]));

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
    $this->get(route('apartments.show', $booking->apartment_id))->assertDontSee($dates);
});

test('a cancel sent from My bookings goes back to My bookings', function () {
    $booking = bookingStartingIn(10);

    $this->actingAs($booking->user)
        ->from(route('bookings.index'))
        ->patch(route('bookings.cancel', $booking))
        ->assertRedirect(route('bookings.index'))
        ->assertSessionHas(FlashType::Success->value);

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
});

test('a pending booking can be cancelled even when its stay has started', function (int $start) {
    $booking = bookingStartingIn($start);

    $this->actingAs($booking->user)
        ->patch(route('bookings.cancel', $booking))
        ->assertSessionHas(FlashType::Success->value);

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
})->with([
    'starts today' => [0],
    'started 2 days ago' => [-2],
]);

test('a user cannot cancel the booking of someone else', function () {
    $booking = bookingStartingIn(10);

    $this->actingAs(User::factory()->create())
        ->patch(route('bookings.cancel', $booking))
        ->assertForbidden();

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

test('a guest cannot cancel a booking and is sent to the login page', function () {
    $booking = bookingStartingIn(10);

    $this->patch(route('bookings.cancel', $booking))
        ->assertRedirect(route('login'));

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

test('a booking that cannot be cancelled stays unchanged and the user sees why', function (BookingStatus $status, int $start, string $reason) {
    $booking = bookingStartingIn($start, $status);

    $this->actingAs($booking->user)
        ->patch(route('bookings.cancel', $booking))
        ->assertRedirect(route('apartments.show', $booking->apartment_id))
        ->assertSessionHas(FlashType::Error->value, __($reason));

    expect($booking->fresh()->status)->toBe($status);
})->with([
    'already cancelled' => [BookingStatus::Cancelled, 10, 'bookings.errors.already_cancelled'],
    'confirmed' => [BookingStatus::Confirmed, 10, 'bookings.errors.confirmed'],
    'pending, stay over' => [BookingStatus::Pending, -5, 'bookings.errors.over'],
]);

test('the cancel button sends a PATCH with a CSRF token to the cancel route', function () {
    $booking = bookingStartingIn(10);

    $this->actingAs($booking->user)
        ->get(route('apartments.show', $booking->apartment_id))
        ->assertOk()
        ->assertSeeInOrder([
            'method="POST" action="'.route('bookings.cancel', $booking).'"',
            'name="_token"',
            'name="_method" value="PATCH"',
            'Cancel booking',
        ], escape: false);
});
