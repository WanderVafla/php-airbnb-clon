<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Apartment Description
    |--------------------------------------------------------------------------
    |
    | The longest description the create form accepts, in characters.
    | The column is "text", so this is a product limit, not a database one.
    |
    */

    'description' => [

        'max_length' => 2000,

    ],

    /*
    |--------------------------------------------------------------------------
    | Apartment Photos
    |--------------------------------------------------------------------------
    |
    | Where the photos are stored and which files the create form accepts.
    | The photos of one apartment go in "{directory}/{apartment id}" on the disk.
    | If you change max_size_kb or max_files, also update .php/uploads.ini.
    |
    */

    'photos' => [

        'disk' => env('APARTMENT_PHOTOS_DISK', 'public'),

        'directory' => 'apartments',

        'max_files' => 10,

        // Unit of Laravel's "max" rule for files: kilobytes (5120 = 5 MB).
        'max_size_kb' => 5120,

        'min_width' => 800,

        'min_height' => 600,

        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],

        // store() refuses new photos when the disk has less free space than this.
        'min_free_space_mb' => 50,

        // apartments:prune-photos keeps folders with a file newer than this,
        // because a request may still be creating their apartment.
        'prune_grace_minutes' => 60,

    ],

    /*
    |--------------------------------------------------------------------------
    | Apartments List
    |--------------------------------------------------------------------------
    |
    | How many apartments one page of the list shows.
    |
    */

    'list' => [

        'per_page' => 12,

    ],

];
