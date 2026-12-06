<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ExampleClassController;
use App\Http\Controllers\Api\RoomAvailabilityController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\UserController;
use App\Http\Middleware\LogApiRequests;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

Route::get('/rooms/availability', RoomAvailabilityController::class);
Route::apiResource('rooms', RoomController::class);
Route::post('/bookings', [BookingController::class, 'store']);
Route::delete('/bookings/{booking}', [BookingController::class, 'destroy']);
Route::apiResource('users', UserController::class);

Route::apiResource('example-classes', ExampleClassController::class)
    ->middleware(LogApiRequests::class);
