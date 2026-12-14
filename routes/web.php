<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\BookingController;

Route::view('/', 'home')->name('home');
Route::middleware('auth')->group(function () {
    Route::resource('apartments', ApartmentController::class)
        ->except(['index', 'show']);

    Route::resource('apartments.bookings', BookingController::class)
        ->only(['create', 'store']);

    Route::patch('bookings/{booking}/cancel', [BookingController::class, 'cancel'])
        ->name('bookings.cancel');
});

// Public: everyone can see the list and the details
Route::resource('apartments', ApartmentController::class)
    ->only(['index', 'show']);
