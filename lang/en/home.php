<?php

/*
|--------------------------------------------------------------------------
| Home page texts shown to users
|--------------------------------------------------------------------------
*/

return [

    'hero' => [
        'title' => 'Find a place to stay',
        'text' => 'Book apartments from local hosts.',
        // Label of the search field, for screen readers
        'location' => 'Location',
        'location_placeholder' => 'Where are you going?',
        'search' => 'Search',
    ],

    'top' => [
        'title' => 'Most rented locations',
        'ranked_by' => 'Ranked by number of bookings',
        // Beside the city: "1 booking", "12 bookings"
        'bookings_count' => ':count booking|:count bookings',
        // "See all in Lausanne"
        'see_all' => 'See all in :city',
        // Labels of the carousel and of its arrows, for screen readers: "Apartments in Lausanne"
        'apartments_in' => 'Apartments in :city',
        'previous' => 'Previous apartments in :city',
        'next' => 'Next apartments in :city',

        'empty' => [
            'title' => 'No popular locations yet',
            'text' => 'Once apartments get booked, the most rented places will show up here.',
            'browse' => 'Browse all apartments',
        ],
    ],

];
