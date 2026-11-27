<?php

use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', function () {
        return ApiResponse::success([
            'status' => 'ok',
            'timestamp' => now('UTC')->toIso8601String(),
        ]);
    })->name('health');

    Route::fallback(function () {
        return ApiResponse::error('not_found', 'The requested API endpoint does not exist.', 404);
    });
});
