<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seeded Administrator
    |--------------------------------------------------------------------------
    |
    | Credentials of the administrator account created by the UserSeeder.
    | They come from .env so no password is committed to the repository.
    |
    */

    'email' => env('ADMIN_EMAIL'),

    'password' => env('ADMIN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Manage Users List
    |--------------------------------------------------------------------------
    |
    | How many users one page of "Manage users" shows (issue #15).
    |
    */

    'users' => [

        'per_page' => 15,

    ],

];
