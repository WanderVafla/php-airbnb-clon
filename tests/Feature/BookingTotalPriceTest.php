<?php

use App\Models\Apartment;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the database sets total price from the nightly price and the number of nights', function () {
    $apartment = Apartment::factory()->create(['price_per_night' => '120.50']);

    $booking = Booking::factory()->for($apartment)->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-05',
    ]);

    expect($booking->refresh()->total_price)->toBe('482.00');
});

test('the database recomputes total price when the dates change', function () {
    $apartment = Apartment::factory()->create(['price_per_night' => '100.00']);
    $booking = Booking::factory()->for($apartment)->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-03',
    ]);

    $booking->update(['end_date' => '2026-12-08']);

    expect($booking->refresh()->total_price)->toBe('700.00');
});

test('the database overrides a total price written by hand', function () {
    $apartment = Apartment::factory()->create(['price_per_night' => '50.00']);
    $booking = Booking::factory()->for($apartment)->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-02',
    ]);

    $booking->forceFill(['total_price' => '1.00'])->save();

    expect($booking->refresh()->total_price)->toBe('50.00');
});

test('changing the nightly price keeps the total price of existing bookings', function () {
    $apartment = Apartment::factory()->create(['price_per_night' => '80.00']);
    $booking = Booking::factory()->for($apartment)->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-04',
    ]);

    $apartment->update(['price_per_night' => '200.00']);

    expect($booking->refresh()->total_price)->toBe('240.00');
});
