<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApartmentController;

/*
 * {apartment} is a bigint id: only digits, and at most 18 so it always fits the column.
 * Any other value ("abc", a 30-digit number) gets a 404 instead of a database error.
 */
Route::pattern('apartment', '[0-9]{1,18}');

Route::view('/', 'home')->name('home');
Route::middleware('auth')->group(function () {
    Route::resource('apartments', ApartmentController::class)
        ->except(['index', 'show']);
});

// Public: everyone can see the list and the details
Route::resource('apartments', ApartmentController::class)
    ->only(['index', 'show']);
