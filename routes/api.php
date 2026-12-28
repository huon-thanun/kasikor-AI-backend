<?php

use Illuminate\Support\Facades\Route;

// Public Health Check
Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'OK',
        'data' => [
            'status' => 'ok',
            'time' => now()->toIso8601String(),
        ],
    ]);
});

require __DIR__.'/api/auth.php';
require __DIR__.'/api/scan.php';
require __DIR__.'/api/chat.php';
