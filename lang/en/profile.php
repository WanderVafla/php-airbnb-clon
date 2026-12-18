<?php

/*
|--------------------------------------------------------------------------
| Profile texts shown to users
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Profile',

    // The account box at the top of the page
    'account' => [
        'member_since' => 'Member since',
        'apartments' => 'My apartments',
        'bookings' => 'My bookings',
    ],

    // Field of both forms
    'current_password' => 'Current password',

    // The form that updates the name and the email
    'info' => [
        'title' => 'Account information',
        'text' => 'Update your name and email.',
        'current_password_hint' => 'Needed to save your changes.',
        'save' => 'Save',
    ],

    // Dialog of resources/js/profile/confirm-changes.js that lists the changes before saving
    'confirm_dialog' => [
        'title' => 'Confirm your changes',
        'unchanged' => "You haven't changed anything.",
        // Between the old and the new value, for screen readers: "Anna becomes Anne"
        'becomes' => 'becomes',
        'cancel' => 'Cancel',
        'submit' => 'Save changes',
    ],

    // The form that changes the password
    'password' => [
        'title' => 'Change password',
        'text' => 'Use at least 8 characters.',
        'new' => 'New password',
        'confirmation' => 'Confirm new password',
        'submit' => 'Update password',
    ],

    'updated' => 'Your profile is updated.',

    'password_updated' => 'Your password is changed.',

    'validation' => [
        // Shown under "Current password" in the account dialog and in the password form.
        'current_password' => 'The provided password does not match your current password.',
    ],

];
