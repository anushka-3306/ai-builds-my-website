<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\BusinessSourceController;
use App\Http\Controllers\FactReviewController;
use App\Http\Controllers\Api\WebsiteGenerationController;
use App\Http\Controllers\Api\WebsiteHistoryController;

// Public authentication routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Business management routes
    Route::post('/businesses', [BusinessController::class, 'store']);
    Route::get('/businesses', [BusinessController::class, 'index']);
    Route::get('/businesses/{id}', [BusinessController::class, 'show']);
    Route::put('/businesses/{id}', [BusinessController::class, 'update']);
    Route::delete('/businesses/{id}', [BusinessController::class, 'destroy']);

    // Business source management routes
    Route::post('/businesses/{businessId}/sources/url', [BusinessSourceController::class, 'storeUrl']);
    Route::post(
    '/businesses/{businessId}/sources/file',
    [BusinessSourceController::class, 'storeFile']
);
Route::post(
    '/businesses/{businessId}/sources/{sourceId}/extract',
    [BusinessSourceController::class, 'extractText']
);
Route::get(
    '/businesses/{businessId}/facts',
    [FactReviewController::class, 'index']
);
Route::patch(
    '/businesses/{businessId}/facts/{factId}',
    [FactReviewController::class, 'update']
);
Route::get(
    '/businesses/{businessId}/generations/{generationId}/preview',
    [\App\Http\Controllers\Api\WebsitePreviewController::class, 'show']
);

Route::get(
    '/businesses/{businessId}/sources',
    [BusinessSourceController::class, 'index']
);

Route::post(
    '/businesses/{businessId}/sources/{sourceId}/extract-facts',
    [BusinessSourceController::class, 'extractFacts']
);
Route::post(
    '/businesses/{businessId}/generate',
    [WebsiteGenerationController::class, 'store']
);
Route::get(
    '/businesses/{businessId}/generations',
    [WebsiteHistoryController::class, 'index']
);
});