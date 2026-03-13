<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StationController;
use App\Http\Controllers\Api\ReservationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

 Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

Route::get('/stations',        [StationController::class, 'index']);
Route::get('/stations/search', [StationController::class, 'search']);
Route::get('/stations/{id}',   [StationController::class, 'show']);

 Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/reservations',          [ReservationController::class, 'index']);
    Route::post('/reservations',         [ReservationController::class, 'store']);
    Route::put('/reservations/{id}',     [ReservationController::class, 'update']);
    Route::delete('/reservations/{id}',  [ReservationController::class, 'destroy']);
    
    Route::get('/sessions', [ReservationController::class, 'sessions']);
});

 Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    Route::get('/users', [AuthController::class, 'getAllUsers']);
    
    Route::post('/stations', [StationController::class, 'store']);
    Route::put('/stations/{id}', [StationController::class, 'update']);
    Route::delete('/stations/{id}', [StationController::class, 'destroy']);

    Route::put('/reservations/{id}/approve', [ReservationController::class, 'approuveReservation']);
    Route::get('/admin/stats', [StationController::class, 'stats']);
});