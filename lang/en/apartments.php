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

    'index' => [
        'title' => 'Apartments',
        // Next to the title: "1 result", "12 results"
        'results' => ':count result|:count results',
        'invalid_filters' => 'The filters were not valid, so they have been cleared.',
        'filters' => [
            // Label of the filter form, for screen readers
            'label' => 'Filter and sort apartments',
            'location' => 'Location',
            'location_placeholder' => 'Any city',
            'scope' => 'Show',
            'sort' => 'Sort by',
            'apply' => 'Apply',
            'reset' => 'Reset',
        ],
        'empty' => [
            'title' => 'No apartments match your filters',
            'text' => 'Try another location or clear the filters.',
            'clear' => 'Clear filters',
            'add' => 'Add an apartment',
        ],
    ],

    // Apartment card of the list and of the home page
    'card' => [
        'no_photo' => 'No photo',
        // "1 room", "3 rooms"
        'rooms' => ':count room|:count rooms',
        // After the price: "120.00 / night"
        'per_night' => '/ night',
        'booked' => 'Booked',
        'available' => 'Available',
    ],

    'show' => [
        // Label of the breadcrumb, for screen readers
        'breadcrumb' => 'Breadcrumb',
        // "Booked until 5 Mar 2027"
        'booked_until' => 'Booked until :date',
        'available_now' => 'Available now',
        // Text of a photo for screen readers: "Photo 2 of Bright studio"
        'photo_alt' => 'Photo :number of :title',
        'previous_photo' => 'Previous photo',
        'next_photo' => 'Next photo',
        'price' => 'Price',
        'rooms' => 'Rooms',
        'location' => 'Location',
        'owner' => 'Owner',
        'about' => 'About this place',
        'no_description' => 'The owner has not written a description yet.',
        'booking' => [
            // Label of the booking box, for screen readers
            'label' => 'Book this apartment',
            'own_apartment' => 'This is your apartment, so you cannot book it.',
            'book' => 'Book',
            'hint' => "You won't be charged yet. Log in required.",
        ],
        'edit' => 'Edit apartment',
        'delete' => 'Delete apartment',
    ],

    'create' => [
        'title' => 'New apartment',
        'text' => 'Offer your place for rent. Fields with * are required.',
        'submit' => 'Create apartment',
    ],

    'edit' => [
        // Browser tab: "Edit Bright studio"
        'page_title' => 'Edit :title',
        'title' => 'Edit apartment',
        // "Change the details of “Bright studio”. …"
        'text' => 'Change the details of “:title”. Fields with * are required.',
        'submit' => 'Save changes',
    ],

    // Apartment form of the create and edit pages; " *" is added after the label of a required field
    'form' => [
        'errors' => 'Please fix the errors below.',
        'title' => 'Title',
        'title_placeholder' => 'e.g. Bright studio near the lake',
        'description' => 'Description',
        'city' => 'City',
        'postal_code' => 'Postal code',
        'street' => 'Street',
        'price_per_night' => 'Price per night',
        'rooms' => 'Number of rooms',
        'photos' => 'Photos',
        // "…at least 800×600 px, max 5 MB each, up to 10 files."
        'photos_hint' => 'You can select several files at once (Ctrl or Shift + click). JPG, PNG or WebP, at least :width×:height px, max :size MB each, up to :files files.',
        'current_photos' => [
            // "Current photos (3)"
            'title' => 'Current photos (:count)',
            'hint' => 'Click a photo to mark it for deletion. Click it again to keep it.',
            // Label of the checkbox of a photo, for screen readers: "Delete photo 2"
            'delete' => 'Delete photo :number',
            'will_be_deleted' => 'Will be deleted',
        ],
        'added_files' => [
            'title' => 'Added files',
            'hint' => 'Click a file to remove it.',
            // Label of a file of the list, for screen readers; resources/js/apartments/photo-list.js fills :name
            'remove' => 'Remove :name',
        ],
        'cancel' => 'Cancel',
    ],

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
        // "Delete “Bright studio”?"
        'title' => 'Delete “:title”?',
        'text' => "This removes the apartment from the platform. This action can't be undone.",
        'confirm' => 'I understand that this apartment will be deleted permanently.',
        'confirm_required' => 'Tick the box to confirm.',
        'cancel' => 'Keep apartment',
        'submit' => 'Delete apartment',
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
