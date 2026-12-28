<?php

use App\Http\Controllers\Api\Chat\ChatController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('chat')->group(function (): void {
    Route::get('/conversations', [ChatController::class, 'index']);
    Route::post('/conversations', [ChatController::class, 'store']);
    Route::get('/conversations/{conversation}', [ChatController::class, 'show'])->whereNumber('conversation');
    Route::post('/conversations/{conversation}/messages', [ChatController::class, 'sendMessage'])
        ->whereNumber('conversation')
        ->middleware('throttle:chat');
    Route::delete('/conversations/{conversation}', [ChatController::class, 'destroy'])->whereNumber('conversation');
    Route::delete('/conversations', [ChatController::class, 'destroyAll']);
});
