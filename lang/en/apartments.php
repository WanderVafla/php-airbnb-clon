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
