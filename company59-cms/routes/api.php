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
    // Retired: group-level throttle:api intentionally remains; 429 under abuse is safe/closed, first hits return 410.
    Route::post('/careers/apply', function () {
        return response()->json([
            'message' => 'Vui lòng gửi CV qua tuyendung@company59.vn / Please send CV to tuyendung@company59.vn.',
        ], 410);
    });

    // Public Contact Form
    Route::post('/contact', [ContactApiController::class, 'submit'])->middleware(['throttle:10,1', 'public.challenge']);

    // Public Sitewide Search
    Route::get('/search', [SearchApiController::class, 'index']);

    // Authenticated Admin API Routes.
    // `admin.destructive` blocks DELETE for editors; `admin.ability` applies the
    // same role matrix as the HTML admin routes (route names are required so an
    // unclassified endpoint fails closed). Controllers repeat the role check as
    // defence in depth.
    Route::prefix('admin')->middleware(['web', 'admin.auth', 'mfa', 'password.change', 'admin.ability', 'admin.destructive', 'public.cache.flush'])->group(function () {
        // Project Management
        Route::post('/projects', [ProjectApiController::class, 'store'])->name('api.admin.projects.store');
        Route::put('/projects/{id}', [ProjectApiController::class, 'update'])->name('api.admin.projects.update');
        Route::delete('/projects/{id}', [ProjectApiController::class, 'destroy'])->name('api.admin.projects.destroy');

        // News Management
        Route::post('/news', [NewsApiController::class, 'store'])->name('api.admin.news.store');
        Route::put('/news/{id}', [NewsApiController::class, 'update'])->name('api.admin.news.update');
        Route::delete('/news/{id}', [NewsApiController::class, 'destroy'])->name('api.admin.news.destroy');

        // System Settings
        Route::put('/settings', [SettingApiController::class, 'update'])->name('api.admin.settings.update');
    });
});
