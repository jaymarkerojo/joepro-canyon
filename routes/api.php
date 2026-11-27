<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\PackageController;
use Illuminate\Support\Facades\Route;

Route::get('/packages', [PackageController::class, 'apiIndex']);
Route::get('/packages/{package}', [PackageController::class, 'apiShow']);
Route::get('/packages/{package}/availability', [PackageController::class, 'apiAvailability']);

Route::middleware('auth')->group(function () {
    Route::post('/bookings', [BookingController::class, 'apiStore']);
});
