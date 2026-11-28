<?php

use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\WidgetConfigController;
use App\Http\Controllers\Api\V1\WidgetEventController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('api.guard')->name('api.v1.')->group(function (): void {
    Route::get('/health', function () {
        return ApiResponse::success([
            'status' => 'ok',
            'timestamp' => now('UTC')->toIso8601String(),
        ]);
    })->name('health');

    Route::middleware('throttle:chat-public')->group(function (): void {
        Route::get('/widget/config', [WidgetConfigController::class, 'show'])->name('widget.config');
        Route::post('/widget/events', [WidgetEventController::class, 'store'])->name('widget.events.store');
        Route::post('/chat/start', [ChatController::class, 'start'])->middleware('throttle:chat-start')->name('chat.start');

        Route::middleware('visitor.auth')->prefix('chat')->name('chat.')->group(function (): void {
            Route::post('/message', [ChatController::class, 'message'])->name('message');
            Route::post('/message/stream', [ChatController::class, 'streamMessage'])->name('message.stream');
            Route::get('/history', [ChatController::class, 'history'])->name('history');
            Route::post('/feedback', [ChatController::class, 'feedback'])->name('feedback');
            Route::post('/lead', [ChatController::class, 'lead'])->name('lead');
            Route::post('/end', [ChatController::class, 'end'])->name('end');
        });
    });

    Route::fallback(function () {
        return ApiResponse::error('not_found', 'The requested API endpoint does not exist.', 404);
    });
});
