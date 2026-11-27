<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now('UTC')->toIso8601String(),
    ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
})->name('health');
