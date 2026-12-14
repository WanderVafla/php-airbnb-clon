<?php

use App\BookingStatus;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the apartment and booking pages list the confirmed dates of other users that are not over', function (string $routeName) {
    $apartment = Apartment::factory()->create();
    $guest = User::factory()->create(['first_name' => 'Zoltan']);
    $booked = fn (BookingStatus $status, int $start, int $end) => Booking::factory()->for($apartment)->for($guest)->create([
        'status' => $status,
        'start_date' => today()->addDays($start),
        'end_date' => today()->addDays($end),
    ]);
    $booked(BookingStatus::Confirmed, 20, 25);
    $booked(BookingStatus::Pending, 5, 8);
    $booked(BookingStatus::Confirmed, -2, 1);
    $booked(BookingStatus::Cancelled, 30, 33);
    $booked(BookingStatus::Confirmed, -10, -5);
    $dates = fn (int $start, int $end): string => today()->addDays($start)->format('j M Y').' → '.today()->addDays($end)->format('j M Y');

    $this->actingAs(User::factory()->create())
        ->get(route($routeName, $apartment))
        ->assertOk()
        ->assertSeeInOrder(['Booked dates', $dates(-2, 1), $dates(20, 25)])
        ->assertDontSee([$dates(5, 8), $dates(30, 33), $dates(-10, -5), 'Zoltan']);
})->with([
    'apartment page' => ['apartments.show'],
    'booking page' => ['apartments.bookings.create'],
]);

test('an apartment with only pending bookings of other users shows no booked dates', function () {
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => BookingStatus::Pending,
        'start_date' => today()->addDays(5),
        'end_date' => today()->addDays(8),
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('No upcoming bookings.')
        ->assertDontSee(today()->addDays(5)->format('j M Y'));
});

test('an apartment without upcoming bookings says so', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('No upcoming bookings.');
});

test('the signed-in user sees their own pending bookings in yellow, their confirmed ones in green, and the confirmed ones of others in red', function () {
    $user = User::factory()->create();
    $apartment = Apartment::factory()->create();
    $booked = fn (?User $author, BookingStatus $status, int $start, int $end) => Booking::factory()
        ->for($apartment)
        ->for($author ?? User::factory(), 'user')
        ->create([
            'status' => $status,
            'start_date' => today()->addDays($start),
            'end_date' => today()->addDays($end),
        ]);
    $booked($user, BookingStatus::Pending, 5, 8);
    $booked($user, BookingStatus::Confirmed, 10, 12);
    $booked(null, BookingStatus::Confirmed, 20, 25);

    $response = $this->actingAs($user)->get(route('apartments.show', $apartment));

    $response->assertOk()->assertSeeInOrder([
        'text-yellow-700', today()->addDays(5)->format('j M Y'), 'Cancel booking',
        'text-green-700', today()->addDays(10)->format('j M Y'),
        'text-red-700', today()->addDays(20)->format('j M Y'),
    ], escape: false);
    expect(substr_count($response->getContent(), 'Cancel booking'))->toBe(1);
});

test('every pending booking of the signed-in user has its own cancel button, a confirmed one has none', function () {
    $user = User::factory()->create();
    $apartment = Apartment::factory()->create();
    $booked = fn (BookingStatus $status, int $start, int $end) => Booking::factory()->for($apartment)->for($user)->create([
        'status' => $status,
        'start_date' => today()->addDays($start),
        'end_date' => today()->addDays($end),
    ]);
    $booked(BookingStatus::Pending, 0, 3);
    $booked(BookingStatus::Pending, 10, 12);
    $booked(BookingStatus::Pending, 20, 25);
    $booked(BookingStatus::Confirmed, 30, 35);

    $response = $this->actingAs($user)->get(route('apartments.show', $apartment));

    $response->assertOk();
    expect(substr_count($response->getContent(), 'Cancel booking'))->toBe(3);
});

test('a guest sees the confirmed bookings in red, without a cancel button', function () {
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => BookingStatus::Confirmed,
        'start_date' => today()->addDays(5),
        'end_date' => today()->addDays(8),
    ]);

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('text-red-700', escape: false)
        ->assertDontSee(['text-yellow-700', 'text-green-700', 'Cancel booking'], escape: false);
});
