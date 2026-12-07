<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApartmentController;

Route::view('/', 'home')->name('home');
Route::middleware('auth')->group(function () {
    Route::resource('apartments', ApartmentController::class)
        ->except(['index', 'show']);
});

// Public: everyone can see the list and the details
Route::resource('apartments', ApartmentController::class)
    ->only(['index', 'show']);
