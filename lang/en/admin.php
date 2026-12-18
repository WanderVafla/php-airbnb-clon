<?php

/*
|--------------------------------------------------------------------------
| Admin texts shown to users
|--------------------------------------------------------------------------
*/

return [

    'users' => [
        'title' => 'Manage users',
        // Shown next to the title: "Admin only · 12 users"
        'count' => 'Admin only · :count users',

        'columns' => [
            'name' => 'Name',
            'email' => 'Email',
            'role' => 'Role',
            'joined' => 'Joined',
            'actions' => 'Actions',
        ],

        'make_admin' => 'Make admin',
        'delete' => 'Delete',

        'promote_dialog' => [
            // "Make Anna Meyer an admin?"
            'title' => 'Make :name an admin?',
            'text' => 'They will be able to manage all users and edit or delete any apartment.',
            'cancel' => 'Cancel',
        ],

        // "Anna Meyer is now an admin."
        'promoted' => ':name is now an admin.',

        'delete_dialog' => [
            // "Delete Anna Meyer?"
            'title' => 'Delete :name?',
            // "This also deletes their 2 apartments, with every booking in them, and their 1 bookings. …"
            'text' => 'This also deletes their :apartments apartments, with every booking in them, and their :bookings bookings. This can\'t be undone.',
            'confirm' => 'I understand that this user and their data will be deleted permanently.',
            'confirm_required' => 'Tick the box to confirm.',
            'cancel' => 'Cancel',
            'submit' => 'Delete user',
        ],

        // "Anna Meyer is deleted."
        'deleted' => ':name is deleted.',

        'errors' => [
            'already_admin' => ':name is already an admin.',
            'delete_self' => 'You can\'t delete your own account.',
        ],

        // Keyed by the UserRole value (users.role)
        'roles' => [
            'user' => 'User',
            'admin' => 'Admin',
        ],

        // Beside the name of the signed-in admin
        'you' => 'You',

        // Under the table: "Showing 1–15 of 42"
        'showing' => 'Showing :first–:last of :total',
    ],

];
