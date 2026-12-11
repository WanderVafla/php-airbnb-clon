<?php

/*
|--------------------------------------------------------------------------
| Booking texts shown to users
|--------------------------------------------------------------------------
*/

return [

    'created' => 'Your booking from :start to :end is created.',

    'errors' => [
        'own_apartment' => 'You cannot book your own apartment.',
        // Shown when the dates share a night with another booking: "…booked from 1 Mar 2027 to 5 Mar 2027…"
        'unavailable' => 'This apartment is already booked from :start to :end. Pick other dates.',
    ],

    'validation' => [
        'total_too_high' => 'The total price of this stay is too high. Choose fewer nights.',
    ],

];
