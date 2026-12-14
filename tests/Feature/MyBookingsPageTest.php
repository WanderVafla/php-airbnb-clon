<?php

use App\BookingStatus;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Create a booking of the user from $start to $end days from today.
 */
function bookingOf(User $user, BookingStatus $status, int $start, int $end, array $apartment = []): Booking
{
    return Booking::factory()
        ->for($user)
        ->for(Apartment::factory()->create($apartment))
        ->create([
            'status' => $status,
            'start_date' => today()->addDays($start),
            'end_date' => today()->addDays($end),
        ]);
}

test('a signed-in user opens the My bookings page from the menu', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertSee('href="'.route('bookings.index').'"', escape: false);

    $this->get(route('bookings.index'))
        ->assertOk()
        ->assertSee('My bookings');
});

test('a guest is sent to the login page', function () {
    $this->get(route('bookings.index'))
        ->assertRedirect(route('login'));
});

test('the page lists the bookings of the user with their apartment and dates, not the bookings of others', function () {
    $user = User::factory()->create();
    $booking = bookingOf($user, BookingStatus::Pending, 10, 13, ['title' => 'My lake flat']);
    bookingOf(User::factory()->create(), BookingStatus::Pending, 10, 13, ['title' => 'Someone else flat']);

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertSee([
            'My lake flat',
            $booking->apartment->address->city,
            today()->addDays(10)->format('j M Y').' → '.today()->addDays(13)->format('j M Y'),
            'href="'.route('apartments.show', $booking->apartment).'"',
        ], escape: false)
        ->assertDontSee('Someone else flat');
});

test('the status comes from the stored status and the dates', function (BookingStatus $status, int $start, int $end, string $label) {
    $user = User::factory()->create();
    bookingOf($user, $status, $start, $end);

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertSee('>'.$label.'</span>', escape: false);
})->with([
    'cancelled, in the future' => [BookingStatus::Cancelled, 10, 13, 'Cancelled'],
    'confirmed, ended yesterday' => [BookingStatus::Confirmed, -5, -1, 'Past'],
    'confirmed, departure today' => [BookingStatus::Confirmed, -3, 0, 'Past'],
    'pending, ended yesterday' => [BookingStatus::Pending, -5, -1, 'Not confirmed'],
    'pending, departure today' => [BookingStatus::Pending, -3, 0, 'Not confirmed'],
    'pending, started yesterday' => [BookingStatus::Pending, -1, 2, 'Current'],
    'confirmed, arrival today' => [BookingStatus::Confirmed, 0, 2, 'Current'],
    'pending, in the future' => [BookingStatus::Pending, 10, 13, 'Pending'],
    'confirmed, in the future' => [BookingStatus::Confirmed, 10, 13, 'Confirmed'],
]);

test('the list shows current, future confirmed, future pending, past, not confirmed, then cancelled bookings', function () {
    $user = User::factory()->create();
    bookingOf($user, BookingStatus::Cancelled, 3, 5, ['title' => 'Cancelled flat']);
    bookingOf($user, BookingStatus::Pending, -3, -2, ['title' => 'Not confirmed flat']);
    bookingOf($user, BookingStatus::Confirmed, -9, -6, ['title' => 'Older past flat']);
    bookingOf($user, BookingStatus::Pending, 4, 6, ['title' => 'Pending flat']);
    bookingOf($user, BookingStatus::Confirmed, -4, -1, ['title' => 'Recent past flat']);
    bookingOf($user, BookingStatus::Confirmed, 20, 22, ['title' => 'Later confirmed flat']);
    bookingOf($user, BookingStatus::Confirmed, -1, 2, ['title' => 'Current flat']);
    bookingOf($user, BookingStatus::Confirmed, 8, 10, ['title' => 'Next confirmed flat']);

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'Current flat',
            'Next confirmed flat',
            'Later confirmed flat',
            'Pending flat',
            'Recent past flat',
            'Older past flat',
            'Not confirmed flat',
            'Cancelled flat',
        ]);
});

test('past, not confirmed and cancelled bookings are greyed out, active ones are not', function () {
    $user = User::factory()->create();
    bookingOf($user, BookingStatus::Confirmed, 20, 23);
    bookingOf($user, BookingStatus::Cancelled, 10, 13);
    bookingOf($user, BookingStatus::Confirmed, -5, -1);
    bookingOf($user, BookingStatus::Pending, -5, -1);

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'bg-white text-stone-900', '>Confirmed</span>',
            'bg-stone-100 text-stone-600', '>Past</span>',
            'bg-stone-100 text-stone-600', '>Not confirmed</span>',
            'bg-stone-100 text-stone-600', '>Cancelled</span>',
        ], escape: false);
});

test('only a pending booking that is not over has a cancel button, which sends a PATCH to cancel it', function () {
    $user = User::factory()->create();
    $pending = bookingOf($user, BookingStatus::Pending, 20, 23);
    $confirmed = bookingOf($user, BookingStatus::Confirmed, 10, 13);
    $notConfirmed = bookingOf($user, BookingStatus::Pending, -5, -1);

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertSee('action="'.route('bookings.cancel', $pending).'"', escape: false)
        ->assertDontSee('action="'.route('bookings.cancel', $confirmed).'"', escape: false)
        ->assertDontSee('action="'.route('bookings.cancel', $notConfirmed).'"', escape: false)
        ->assertSee('name="_method" value="PATCH"', escape: false);
});

test('a user without bookings sees a message and a link to the apartments', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertSee('You have no bookings yet')
        ->assertSee('href="'.route('apartments.index').'"', escape: false)
        ->assertDontSee('<table', escape: false);
});

test('the list shows 10 bookings per page', function () {
    $user = User::factory()->create();
    foreach (range(1, 11) as $week) {
        bookingOf($user, BookingStatus::Pending, $week * 7, $week * 7 + 2);
    }

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertSee('Showing 1–10 of 11')
        ->assertSee('Cancel booking')
        ->assertSee(today()->addDays(7)->format('j M Y').' →')
        ->assertDontSee(today()->addDays(77)->format('j M Y').' →');

    $this->get(route('bookings.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Showing 11–11 of 11')
        ->assertSee(today()->addDays(77)->format('j M Y').' →');
});
