<?php

/*
|--------------------------------------------------------------------------
| Booking texts shown to users
|--------------------------------------------------------------------------
*/

return [

    'created' => 'Your booking from :start to :end is created.',

    'cancelled' => 'Your booking from :start to :end is cancelled.',

    'errors' => [
        'own_apartment' => 'You cannot book your own apartment.',
        // Shown when the dates share a night with another booking: "…booked from 1 Mar 2027 to 5 Mar 2027…"
        'unavailable' => 'This apartment is already booked from :start to :end. Pick other dates.',
        'already_cancelled' => 'This booking is already cancelled.',
        'confirmed' => 'This booking is confirmed, so it cannot be cancelled.',
        'over' => 'This stay is over, so it cannot be cancelled.',
    ],

    // Status pills of the My bookings page (BookingListStatus).
    'list_status' => [
        'current' => 'Current',
        'confirmed' => 'Confirmed',
        'pending' => 'Pending',
        'past' => 'Past',
        'not_confirmed' => 'Not confirmed',
        'cancelled' => 'Cancelled',
    ],

    'validation' => [
        // Names of the fields in validation messages: "The check-in date field is required."
        'attributes' => [
            'start_date' => 'check-in date',
            'end_date' => 'check-out date',
        ],
        'total_too_high' => 'The total price of this stay is too high. Choose fewer nights.',
    ],

];
