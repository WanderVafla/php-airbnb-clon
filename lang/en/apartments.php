<?php

/*
|--------------------------------------------------------------------------
| Apartment texts shown to users
|--------------------------------------------------------------------------
*/

return [

    'created' => 'Apartment created.',

    'updated' => 'Apartment updated.',

    'deleted' => 'Apartment deleted.',

    // Choices of the "Show" filter of the list, by ApartmentScope value.
    'scope' => [
        'all' => 'All',
        'mine' => 'My apartments',
        'booked' => 'My bookings',
    ],

    // Choices of the "Sort by" list, by ApartmentSort value.
    'sort' => [
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'rooms_asc' => 'Rooms: fewest first',
        'rooms_desc' => 'Rooms: most first',
    ],

    'delete_dialog' => [
        'confirm_required' => 'Tick the box to confirm.',
    ],

    'errors' => [
        'server' => 'Something went wrong on our side. Please try again later.',
        'has_upcoming_bookings' => 'This apartment has upcoming bookings, so it cannot be deleted.',
    ],

    'validation' => [
        // Name of one photo in validation messages: "The photo #2 field must be an image."
        'photo_attribute' => 'photo #:position',
        'photos_min' => 'The apartment must keep at least one photo.',
        'photos_max' => 'The apartment can have at most :max photos.',
    ],

];
