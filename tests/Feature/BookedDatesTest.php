<?php

use App\BookingStatus;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the apartment and booking pages list the booked dates that are not cancelled or over', function (string $routeName) {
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
        ->assertSeeInOrder(['Booked dates', $dates(-2, 1), $dates(5, 8), $dates(20, 25)])
        ->assertDontSee([$dates(30, 33), $dates(-10, -5), 'Zoltan']);
})->with([
    'apartment page' => ['apartments.show'],
    'booking page' => ['apartments.bookings.create'],
]);

test('an apartment without upcoming bookings says so', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('No upcoming bookings.');
});
