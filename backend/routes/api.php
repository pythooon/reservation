<?php

use App\Reservation\Http\Controller\Api\BookingController;
use App\Reservation\Http\Controller\Api\ResourceController;
use Illuminate\Support\Facades\Route;

Route::get('/resources', [ResourceController::class, 'index'])->name('api.resources.index');
Route::get('/bookings', [BookingController::class, 'index'])->name('api.bookings.index');
Route::post('/bookings', [BookingController::class, 'store'])->name('api.bookings.store');
