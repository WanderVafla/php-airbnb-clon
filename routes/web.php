<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;

Route::get('/', HomeController::class)->name('home');
Route::middleware('auth')->group(function () {
    Route::resource('apartments', ApartmentController::class)
        ->except(['index', 'show']);

    Route::resource('apartments.bookings', BookingController::class)
        ->only(['create', 'store']);

    Route::get('bookings', [BookingController::class, 'index'])
        ->name('bookings.index');

    Route::patch('bookings/{booking}/cancel', [BookingController::class, 'cancel'])
        ->name('bookings.cancel');

    Route::get('profile', ProfileController::class)->name('profile.edit');
});

// Public: everyone can see the list and the details
Route::resource('apartments', ApartmentController::class)
    ->only(['index', 'show']);
