<?php

use App\Http\Controllers\Api\v1\CareerApiController;
use App\Http\Controllers\Api\v1\ContactApiController;
use App\Http\Controllers\Api\v1\NavigationApiController;
use App\Http\Controllers\Api\v1\NewsApiController;
use App\Http\Controllers\Api\v1\ProjectApiController;
use App\Http\Controllers\Api\v1\SearchApiController;
use App\Http\Controllers\Api\v1\SettingApiController;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // Health & System Info
    Route::get('/health', function () {
        return ApiResponse::success([
            'status'  => 'healthy',
            'service' => 'Company 59 CMS API',
            'env'     => config('app.env'),
        ]);
    });

    // Public Configuration & Navigation
    Route::get('/config', [SettingApiController::class, 'publicConfig']);
    Route::get('/navigation', [NavigationApiController::class, 'index']);
    Route::get('/menu', [NavigationApiController::class, 'index']);

    // Public Projects
    Route::get('/projects', [ProjectApiController::class, 'index']);
    Route::get('/projects/{id}', [ProjectApiController::class, 'show']);

    // Public News
    Route::get('/news', [NewsApiController::class, 'index']);
    Route::get('/news/{id}', [NewsApiController::class, 'show']);

    // Public Careers & Online Applications
    Route::get('/careers', [CareerApiController::class, 'index']);
    Route::post('/careers/apply', [CareerApiController::class, 'apply'])->middleware('throttle:10,1');

    // Public Contact Form
    Route::post('/contact', [ContactApiController::class, 'submit'])->middleware('throttle:10,1');

    // Public Sitewide Search
    Route::get('/search', [SearchApiController::class, 'index']);

    // Authenticated Admin API Routes
    Route::prefix('admin')->middleware(['web', 'admin.auth'])->group(function () {
        // Project Management
        Route::post('/projects', [ProjectApiController::class, 'store']);
        Route::put('/projects/{id}', [ProjectApiController::class, 'update']);
        Route::delete('/projects/{id}', [ProjectApiController::class, 'destroy']);

        // News Management
        Route::post('/news', [NewsApiController::class, 'store']);
        Route::put('/news/{id}', [NewsApiController::class, 'update']);
        Route::delete('/news/{id}', [NewsApiController::class, 'destroy']);

        // System Settings
        Route::put('/settings', [SettingApiController::class, 'update']);
    });
});
