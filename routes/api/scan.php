<?php

use App\Http\Controllers\Api\Scan\DiseaseController;
use App\Http\Controllers\Api\Scan\ScanController;
use Illuminate\Support\Facades\Route;

// Public Published Knowledge Base Routes
Route::get('/diseases', [DiseaseController::class, 'index']);
Route::get('/diseases/{label_key}', [DiseaseController::class, 'show']);

// Protected Scan & History Routes
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/scans', [ScanController::class, 'index']);
    Route::post('/scans', [ScanController::class, 'store'])->middleware('throttle:scans');
    Route::get('/scans/{scan}', [ScanController::class, 'show'])->whereNumber('scan');
    Route::get('/scans/{scan}/image', [ScanController::class, 'image'])
        ->whereNumber('scan')
        ->name('api.scans.image');
    Route::post('/scans/{scan}/feedback', [ScanController::class, 'feedback'])->whereNumber('scan');
    Route::delete('/scans/{scan}', [ScanController::class, 'destroy'])->whereNumber('scan');
    Route::delete('/scans', [ScanController::class, 'destroyAll']);
});
