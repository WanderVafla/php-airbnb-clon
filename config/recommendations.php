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
    | Each page with recommendations gets its own section like this one.
    |
    */

    'home' => [

        'locations' => 3,

        'apartments_per_location' => 2,

        'booking_statuses' => $defaultBookingStatuses,

    ],

];
