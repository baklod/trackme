<?php

use App\Http\Controllers\Api\TrackerController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');
    Route::get('/device/edit', [DeviceController::class, 'edit'])->name('device.edit');
    Route::patch('/device', [DeviceController::class, 'update'])->name('device.update');

    Route::post('/devices', [
        DeviceController::class,
        'store',
    ])->name('devices.store');

    Route::get('/devices/{deviceId}/latest', [
        TrackerController::class,
        'latestLocation',
    ]);

    Route::get('/devices/{deviceId}/history', [
        TrackerController::class,
        'locationHistory',
    ]);
});
