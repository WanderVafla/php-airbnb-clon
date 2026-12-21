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

    // Button that cancels a pending booking (My bookings, booked dates)
    'cancel' => 'Cancel booking',

    // Booking page of an apartment
    'create' => [
        'title' => 'Confirm your booking',
        'back' => 'Back to apartment',
        'not_created' => 'No booking was created.',
        // Labels of the two boxes, for screen readers
        'summary' => 'Apartment summary',
        'form' => 'Booking form',
        // "Owner: Anna"
        'owner' => 'Owner: :name',
        // Before the chosen day: "Check-in: Mon 1 Mar 2027"
        'check_in' => 'Check-in:',
        'change' => 'Change',
        'choose_check_out' => 'Choose check-out',
        'see_total' => 'See total',
        'update_total' => 'Update total',
        // "120.00 × 3 nights"
        'nights' => ':count night|:count nights',
        'total' => 'Total',
        'confirm' => 'Confirm booking',
        'cancel' => 'Cancel',
        'choose_dates' => 'Choose your dates to see the total.',
    ],

    // Month calendar of the booking page
    'calendar' => [
        'choose_check_in' => 'Choose your check-in day',
        'choose_check_out' => 'Choose your check-out day',
        // Column headers, Monday first
        'weekdays' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        // Added to the label of a day, for screen readers: "Monday 1 March 2027, check-in, booked"
        'day_check_in' => 'check-in',
        'day_booked' => 'booked',
        'legend' => [
            'free' => 'Free',
            'selected' => 'Selected',
            'booked' => 'Booked',
            'not_available' => 'Not available',
        ],
    ],

    // Booked dates of an apartment (details page and booking page)
    'booked_dates' => [
        'title' => 'Booked dates',
        'empty' => 'No upcoming bookings.',
        // Beside a booking of the signed-in user
        'yours' => 'Your',
        'hint' => 'The second date is the departure day: you can arrive on that day.',
    ],

    // My bookings page
    'index' => [
        'title' => 'My bookings',
        'empty' => [
            'title' => 'You have no bookings yet',
            'text' => 'Find an apartment you like and book your first stay.',
            'browse' => 'Browse apartments',
        ],
        'columns' => [
            'apartment' => 'Apartment',
            'dates' => 'Dates',
            'status' => 'Status',
            'action' => 'Action',
        ],
        // Under the table: "Showing 1–10 of 24"
        'showing' => 'Showing :first–:last of :total',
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
