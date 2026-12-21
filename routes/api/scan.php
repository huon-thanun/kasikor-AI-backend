<?php

use App\Http\Controllers\Api\Scan\ScanController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/scans', [ScanController::class, 'index']);
    Route::post('/scans', [ScanController::class, 'store'])->middleware('throttle:scans');
    Route::get('/scans/{scan}', [ScanController::class, 'show'])->whereNumber('scan');
    Route::post('/scans/{scan}/feedback', [ScanController::class, 'feedback'])->whereNumber('scan');
    Route::delete('/scans/{scan}', [ScanController::class, 'destroy'])->whereNumber('scan');
    Route::delete('/scans', [ScanController::class, 'destroyAll']);
});
