<?php

use App\BookingStatus;

/**
 * The booking statuses that count as a rental, used by every page unless its section sets another list.
 * By default only confirmed bookings count: a pending booking is a request the owner has not accepted yet.
 * Only BookingStatus cases go here; anything else throws an error.
 *
 * @var list<BookingStatus> $defaultBookingStatuses
 */
$defaultBookingStatuses = [
    BookingStatus::Confirmed,
];

/**
 * How many days back a booking counts, by its arrival day (start_date): a booking counts when it
 * starts on or after today minus this number of days; future stays count too. Used by every page
 * unless its section sets another value. null counts every booking, whatever its date.
 * Write null or a whole number of at least 1. Any other value (0, -5, a string such as "30")
 * does not break the site: it is logged as an error in storage/logs and every booking counts.
 *
 * @var positive-int|null $defaultBookingPeriodDays
 */
$defaultBookingPeriodDays = null;

return [

    /*
    |--------------------------------------------------------------------------
    | Home Page
    |--------------------------------------------------------------------------
    |
    | The home page shows the most rented cities (issue #13), with apartment
    | suggestions in each: how many cities, and how many apartments per city.
    | booking_statuses uses the default above; set another list here, such as
    | [BookingStatus::Confirmed, BookingStatus::Pending], to change this page only.
    | booking_period_days uses the default above too; set a number of days here,
    | such as 365 for the last year, to change this page only.
    | Each page with recommendations gets its own section like this one.
    |
    */

    'home' => [

        'locations' => 3,

        'apartments_per_location' => 2,

        'booking_statuses' => $defaultBookingStatuses,

        'booking_period_days' => $defaultBookingPeriodDays,

    ],

];
