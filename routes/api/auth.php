<?php

use App\Http\Controllers\Api\Auth\FirebaseAuthController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\PasswordController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::post('/register', RegisterController::class)->middleware('throttle:10,1');
Route::post('/login', LoginController::class)->middleware('throttle:5,1');
Route::post('/auth/firebase', FirebaseAuthController::class)->middleware('throttle:10,1');
Route::post('/auth/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:5,1');

// Protected Authentication & Profile Routes
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', LogoutController::class);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [PasswordController::class, 'change']);

    // Backward-compatible alias of GET /api/profile
    Route::get('/user', [ProfileController::class, 'show']);
});
