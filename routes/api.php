<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\LanguageController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TranslationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Authentication routes (public)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public routes (no authentication required for export endpoint)
Route::get('/export', [ExportController::class, 'export']);

// Protected routes (require authentication)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Translation management routes
    Route::apiResource('translations', TranslationController::class);
    Route::get('/translations/search', [TranslationController::class, 'search']);

    // Language management routes
    Route::apiResource('languages', LanguageController::class);

    // Tag management routes
    Route::apiResource('tags', TagController::class);
});
