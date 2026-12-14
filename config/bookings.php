<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Booking Length
    |--------------------------------------------------------------------------
    |
    | The longest stay one booking can cover, in nights.
    | The database has no limit, so this is a product limit.
    |
    */

    'max_nights' => 365,

    /*
    |--------------------------------------------------------------------------
    | My Bookings List
    |--------------------------------------------------------------------------
    |
    | How many bookings one page of "My bookings" shows (issue #10).
    |
    */

    'list' => [

        'per_page' => 10,

    ],

];
