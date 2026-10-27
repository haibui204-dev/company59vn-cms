<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BatchOperationController;
use App\Http\Controllers\Admin\CapacityReportController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CongtrinhxaydungController;
use App\Http\Controllers\Admin\ContentPreviewController;
use App\Http\Controllers\Admin\CongtythanhvienController;
use App\Http\Controllers\Admin\CopyrightController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DataExchangeController;
use App\Http\Controllers\Admin\DuandautuController;
use App\Http\Controllers\Admin\EquipmentController;
use App\Http\Controllers\Admin\GioithieuController;
use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\ImageUploadController;
use App\Http\Controllers\Admin\LangController;
use App\Http\Controllers\Admin\LeadershipController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MfaController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\SearchAdminController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UrlAliasController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Admin\RecruitmentController;
use App\Http\Controllers\Admin\SubpageBannerController;
use Illuminate\Support\Facades\Route;


Route::prefix('cpanellogin')->name('admin.')->group(function () {
    // Auth routes (login GET is unthrottled; login POST is throttled)
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::middleware('throttle:admin-login')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Password reset (Laravel password broker; tokens live in password_reset_tokens).
    Route::middleware('throttle:6,1')->group(function () {
        Route::get('/forgot-password', [\App\Http\Controllers\Admin\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
        Route::post('/forgot-password', [\App\Http\Controllers\Admin\ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
        Route::get('/reset-password/{token}', [\App\Http\Controllers\Admin\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
        Route::post('/reset-password', [\App\Http\Controllers\Admin\ResetPasswordController::class, 'reset'])->name('password.store');
    });

    // MFA challenge: reached after a valid password but before the user is
    // authenticated. Throttled per pending account/IP.
    Route::prefix('mfa')->name('mfa.')->group(function () {
        Route::get('/challenge', [MfaController::class, 'challenge'])->name('challenge');
        Route::post('/challenge', [MfaController::class, 'verifyChallenge'])
            ->middleware('throttle:mfa-challenge')
            ->name('challenge.submit');

        Route::middleware(['admin.auth', 'mfa', 'password.change'])->group(function () {
            Route::get('/setup', [MfaController::class, 'showSetup'])->name('setup');
            Route::post('/setup', [MfaController::class, 'beginSetup'])->name('setup.begin');
            Route::post('/enable', [MfaController::class, 'enable'])->name('enable');
            Route::get('/recovery-codes', [MfaController::class, 'showRecoveryCodes'])->name('recovery-codes');
            Route::post('/recovery-codes', [MfaController::class, 'regenerateRecoveryCodes'])->name('recovery-codes.regenerate');
            Route::post('/disable', [MfaController::class, 'disable'])->name('disable');
        });
    });

    Route::middleware(['admin.auth', 'mfa', 'password.change'])->group(function () {
        Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('change-password');
        Route::post('/change-password', [AuthController::class, 'changePassword'])->name('change-password.submit');
        Route::post('/logout-other-sessions', [AuthController::class, 'logoutOtherSessions'])->name('logout-other-sessions');
    });

    // Protected Admin routes. AdminAbility enforces the config matrix from the
    // route name before the controller runs; AdminDestructive is a second
    // method-level DELETE guard. mfa/password.change enforce the B-10 session
    // gates before the ability matrix.
    Route::middleware(['admin.auth', 'mfa', 'password.change', 'admin.ability', 'admin.destructive', 'public.cache.flush'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Upload Image Route
        Route::post('/upload-image', [ImageUploadController::class, 'upload'])->name('image.upload');

        // Settings
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

        // Menu
        Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
        Route::get('/menu/create', [MenuController::class, 'create'])->name('menu.create');
        Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
        Route::get('/menu/{id}/edit', [MenuController::class, 'edit'])->name('menu.edit');
        Route::put('/menu/{id}', [MenuController::class, 'update'])->name('menu.update');
        Route::delete('/menu/{id}', [MenuController::class, 'destroy'])->name('menu.destroy');

        // Lang UI Translator
        Route::get('/lang', [LangController::class, 'index'])->name('lang.index');
        Route::post('/lang/{id}', [LangController::class, 'update'])->name('lang.update');

        // Hero Slides
        Route::get('/hero-slides', [HeroSlideController::class, 'index'])->name('hero-slides.index');
        Route::get('/hero-slides/create', [HeroSlideController::class, 'create'])->name('hero-slides.create');
        Route::post('/hero-slides', [HeroSlideController::class, 'store'])->name('hero-slides.store');
        Route::get('/hero-slides/{id}/edit', [HeroSlideController::class, 'edit'])->name('hero-slides.edit');
        Route::put('/hero-slides/{id}', [HeroSlideController::class, 'update'])->name('hero-slides.update');
        Route::delete('/hero-slides/{id}', [HeroSlideController::class, 'destroy'])->name('hero-slides.destroy');

        // Subpage Banners Management
        Route::get('/banners', [SubpageBannerController::class, 'index'])->name('banners.index');
        Route::post('/banners', [SubpageBannerController::class, 'update'])->name('banners.update');
        Route::post('/banners/{pageKey}/reset', [SubpageBannerController::class, 'reset'])->name('banners.reset');

        // Video & Drone 4K
        Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
        Route::get('/videos/create', [VideoController::class, 'create'])->name('videos.create');
        Route::post('/videos', [VideoController::class, 'store'])->name('videos.store');
        Route::get('/videos/{id}/edit', [VideoController::class, 'edit'])->name('videos.edit');
        Route::put('/videos/{id}', [VideoController::class, 'update'])->name('videos.update');
        Route::delete('/videos/{id}', [VideoController::class, 'destroy'])->name('videos.destroy');

        // Copyright / Footer
        Route::get('/copyright', [CopyrightController::class, 'index'])->name('copyright.index');
        Route::post('/copyright', [CopyrightController::class, 'update'])->name('copyright.update');

        // Categories
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::post('/categories/bulk-delete', [CategoryController::class, 'bulkDelete'])->name('categories.bulk-delete');

        // Gioithieu
        Route::get('/gioithieu', [GioithieuController::class, 'index'])->name('gioithieu.index');
        Route::post('/gioithieu', [GioithieuController::class, 'update'])->name('gioithieu.update');

        // Leadership
        Route::get('/leadership', [LeadershipController::class, 'index'])->name('leadership.index');
        Route::get('/leadership/create', [LeadershipController::class, 'create'])->name('leadership.create');
        Route::post('/leadership', [LeadershipController::class, 'store'])->name('leadership.store');
        Route::get('/leadership/{id}/edit', [LeadershipController::class, 'edit'])->name('leadership.edit');
        Route::put('/leadership/{id}', [LeadershipController::class, 'update'])->name('leadership.update');
        Route::delete('/leadership/{id}', [LeadershipController::class, 'destroy'])->name('leadership.destroy');
        Route::post('/leadership/bulk-delete', [LeadershipController::class, 'bulkDelete'])->name('leadership.bulk-delete');

        // History Timeline
        Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
        Route::get('/history/create', [HistoryController::class, 'create'])->name('history.create');
        Route::post('/history', [HistoryController::class, 'store'])->name('history.store');
        Route::get('/history/{id}/edit', [HistoryController::class, 'edit'])->name('history.edit');
        Route::put('/history/{id}', [HistoryController::class, 'update'])->name('history.update');
        Route::delete('/history/{id}', [HistoryController::class, 'destroy'])->name('history.destroy');
        Route::post('/history/bulk-delete', [HistoryController::class, 'bulkDelete'])->name('history.bulk-delete');

        // Capacity Reports (PDF Downloads)
        Route::get('/capacity-reports', [CapacityReportController::class, 'index'])->name('capacity-reports.index');
        Route::get('/capacity-reports/create', [CapacityReportController::class, 'create'])->name('capacity-reports.create');
        Route::post('/capacity-reports', [CapacityReportController::class, 'store'])->name('capacity-reports.store');
        Route::get('/capacity-reports/{id}/edit', [CapacityReportController::class, 'edit'])->name('capacity-reports.edit');
        Route::put('/capacity-reports/{id}', [CapacityReportController::class, 'update'])->name('capacity-reports.update');
        Route::delete('/capacity-reports/{id}', [CapacityReportController::class, 'destroy'])->name('capacity-reports.destroy');
        Route::post('/capacity-reports/bulk-delete', [CapacityReportController::class, 'bulkDelete'])->name('capacity-reports.bulk-delete');

        // Equipment
        Route::get('/equipment', [EquipmentController::class, 'index'])->name('equipment.index');
        Route::get('/equipment/create', [EquipmentController::class, 'create'])->name('equipment.create');
        Route::post('/equipment', [EquipmentController::class, 'store'])->name('equipment.store');
        Route::get('/equipment/{id}/edit', [EquipmentController::class, 'edit'])->name('equipment.edit');
        Route::put('/equipment/{id}', [EquipmentController::class, 'update'])->name('equipment.update');
        Route::delete('/equipment/{id}', [EquipmentController::class, 'destroy'])->name('equipment.destroy');
        Route::post('/equipment/bulk-delete', [EquipmentController::class, 'bulkDelete'])->name('equipment.bulk-delete');

        // Member Companies (Subsidiaries)
        Route::get('/subsidiaries', [CongtythanhvienController::class, 'index'])->name('subsidiaries.index');
        Route::get('/subsidiaries/create', [CongtythanhvienController::class, 'create'])->name('subsidiaries.create');
        Route::post('/subsidiaries', [CongtythanhvienController::class, 'store'])->name('subsidiaries.store');
        Route::get('/subsidiaries/{id}/edit', [CongtythanhvienController::class, 'edit'])->name('subsidiaries.edit');
        Route::put('/subsidiaries/{id}', [CongtythanhvienController::class, 'update'])->name('subsidiaries.update');
        Route::delete('/subsidiaries/{id}', [CongtythanhvienController::class, 'destroy'])->name('subsidiaries.destroy');
        Route::post('/subsidiaries/bulk-delete', [CongtythanhvienController::class, 'bulkDelete'])->name('subsidiaries.bulk-delete');
        Route::post('/subsidiaries/bulk-status', [CongtythanhvienController::class, 'bulkStatus'])->name('subsidiaries.bulk-status');

        // Projects (Congtrinhxaydung)
        Route::get('/projects', [CongtrinhxaydungController::class, 'index'])->name('projects.index');
        Route::get('/projects/create', [CongtrinhxaydungController::class, 'create'])->name('projects.create');
        Route::post('/projects', [CongtrinhxaydungController::class, 'store'])->name('projects.store');
        Route::get('/projects/{id}/edit', [CongtrinhxaydungController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{id}', [CongtrinhxaydungController::class, 'update'])->name('projects.update');
        Route::delete('/projects/{id}', [CongtrinhxaydungController::class, 'destroy'])->name('projects.destroy');
        Route::post('/projects/bulk-delete', [CongtrinhxaydungController::class, 'bulkDelete'])->name('projects.bulk-delete');
        Route::post('/projects/bulk-status', [CongtrinhxaydungController::class, 'bulkStatus'])->name('projects.bulk-status');
        // B-16: draft preview. Authenticated + content.view; no public route.
        Route::get('/preview/projects/{id}', [ContentPreviewController::class, 'project'])->name('previews.projects');

        // Investments (Duandautu)
        Route::get('/investments', [DuandautuController::class, 'index'])->name('investments.index');
        Route::get('/investments/create', [DuandautuController::class, 'create'])->name('investments.create');
        Route::post('/investments', [DuandautuController::class, 'store'])->name('investments.store');
        Route::get('/investments/{id}/edit', [DuandautuController::class, 'edit'])->name('investments.edit');
        Route::put('/investments/{id}', [DuandautuController::class, 'update'])->name('investments.update');
        Route::delete('/investments/{id}', [DuandautuController::class, 'destroy'])->name('investments.destroy');
        Route::post('/investments/bulk-delete', [DuandautuController::class, 'bulkDelete'])->name('investments.bulk-delete');
        Route::post('/investments/bulk-status', [DuandautuController::class, 'bulkStatus'])->name('investments.bulk-status');

        // News
        Route::get('/news', [NewsController::class, 'index'])->name('news.index');
        Route::get('/news/create', [NewsController::class, 'create'])->name('news.create');
        Route::post('/news', [NewsController::class, 'store'])->name('news.store');
        Route::get('/news/{id}/edit', [NewsController::class, 'edit'])->name('news.edit');
        Route::put('/news/{id}', [NewsController::class, 'update'])->name('news.update');
        Route::delete('/news/{id}', [NewsController::class, 'destroy'])->name('news.destroy');
        Route::post('/news/bulk-delete', [NewsController::class, 'bulkDelete'])->name('news.bulk-delete');
        Route::post('/news/bulk-status', [NewsController::class, 'bulkStatus'])->name('news.bulk-status');
        // B-16: draft preview. Authenticated + content.view; no public route.
        Route::get('/preview/news/{id}', [ContentPreviewController::class, 'news'])->name('previews.news');

        // URL Alias (SEO Slugs)
        Route::get('/url-alias', [UrlAliasController::class, 'index'])->name('url-alias.index');
        Route::post('/url-alias', [UrlAliasController::class, 'store'])->name('url-alias.store');
        Route::delete('/url-alias/{id}', [UrlAliasController::class, 'destroy'])->name('url-alias.destroy');
        Route::post('/url-alias/bulk-delete', [UrlAliasController::class, 'bulkDelete'])->name('url-alias.bulk-delete');

        // Form Tuyendung Submissions
        Route::get('/formtuyendung', [\App\Http\Controllers\Admin\FormtuyendungController::class, 'index'])->name('formtuyendung.index');
        Route::post('/formtuyendung/{id}/status', [\App\Http\Controllers\Admin\FormtuyendungController::class, 'updateWorkflow'])->name('formtuyendung.status');
        Route::get('/formtuyendung/download/{id}', [\App\Http\Controllers\Admin\FormtuyendungController::class, 'downloadCv'])->name('formtuyendung.download');
        Route::delete('/formtuyendung/{id}', [\App\Http\Controllers\Admin\FormtuyendungController::class, 'destroy'])->name('formtuyendung.destroy');
        Route::post('/formtuyendung/bulk-delete', [\App\Http\Controllers\Admin\FormtuyendungController::class, 'bulkDelete'])->name('formtuyendung.bulk-delete');

        // Contact Messages
        Route::get('/contact', [\App\Http\Controllers\Admin\ContactAdminController::class, 'index'])->name('contact.index');
        Route::post('/contact/{id}/status', [\App\Http\Controllers\Admin\ContactAdminController::class, 'updateWorkflow'])->name('contact.status');
        Route::delete('/contact/{id}', [\App\Http\Controllers\Admin\ContactAdminController::class, 'destroy'])->name('contact.destroy');
        Route::post('/contact/bulk-delete', [\App\Http\Controllers\Admin\ContactAdminController::class, 'bulkDelete'])->name('contact.bulk-delete');

        // Recruitment (Job Postings)
        Route::get('/recruitment', [RecruitmentController::class, 'index'])->name('recruitment.index');
        Route::get('/recruitment/create', [RecruitmentController::class, 'create'])->name('recruitment.create');
        Route::post('/recruitment', [RecruitmentController::class, 'store'])->name('recruitment.store');
        Route::get('/recruitment/{id}/edit', [RecruitmentController::class, 'edit'])->name('recruitment.edit');
        Route::put('/recruitment/{id}', [RecruitmentController::class, 'update'])->name('recruitment.update');
        Route::delete('/recruitment/{id}', [RecruitmentController::class, 'destroy'])->name('recruitment.destroy');
        Route::post('/recruitment/bulk-delete', [RecruitmentController::class, 'bulkDelete'])->name('recruitment.bulk-delete');
        Route::post('/recruitment/bulk-status', [RecruitmentController::class, 'bulkStatus'])->name('recruitment.bulk-status');

        // Awards & Military Orders
        Route::get('/awards', [\App\Http\Controllers\Admin\AwardController::class, 'index'])->name('awards.index');
        Route::get('/awards/create', [\App\Http\Controllers\Admin\AwardController::class, 'create'])->name('awards.create');
        Route::post('/awards', [\App\Http\Controllers\Admin\AwardController::class, 'store'])->name('awards.store');
        Route::get('/awards/{id}/edit', [\App\Http\Controllers\Admin\AwardController::class, 'edit'])->name('awards.edit');
        Route::put('/awards/{id}', [\App\Http\Controllers\Admin\AwardController::class, 'update'])->name('awards.update');
        Route::delete('/awards/{id}', [\App\Http\Controllers\Admin\AwardController::class, 'destroy'])->name('awards.destroy');
        Route::post('/awards/bulk-delete', [\App\Http\Controllers\Admin\AwardController::class, 'bulkDelete'])->name('awards.bulk-delete');

        // Centralized Media Asset Manager
        Route::get('/media', [\App\Http\Controllers\Admin\MediaController::class, 'index'])->name('media.index');
        Route::get('/media/api', [\App\Http\Controllers\Admin\MediaController::class, 'api'])->name('media.api');
        Route::post('/media/upload', [\App\Http\Controllers\Admin\MediaController::class, 'upload'])
            ->middleware('throttle:media-upload')
            ->name('media.upload');
        Route::post('/media/sync', [\App\Http\Controllers\Admin\MediaController::class, 'sync'])->name('media.sync');
        Route::delete('/media/{id}', [\App\Http\Controllers\Admin\MediaController::class, 'destroy'])->name('media.destroy');
        Route::post('/media/bulk-delete', [\App\Http\Controllers\Admin\MediaController::class, 'bulkDelete'])->name('media.bulk-delete');

        // Controlled Homepage Sections
        Route::get('/homepage-sections', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'index'])->name('homepage-sections.index');
        Route::post('/homepage-sections', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'update'])->name('homepage-sections.update');

        // SEO 301 Redirect Rules
        Route::get('/redirects', [\App\Http\Controllers\Admin\RedirectController::class, 'index'])->name('redirects.index');
        Route::post('/redirects', [\App\Http\Controllers\Admin\RedirectController::class, 'store'])->name('redirects.store');
        Route::delete('/redirects/{id}', [\App\Http\Controllers\Admin\RedirectController::class, 'destroy'])->name('redirects.destroy');
        Route::post('/redirects/bulk-delete', [\App\Http\Controllers\Admin\RedirectController::class, 'bulkDelete'])->name('redirects.bulk-delete');

        // Hero Slides & Videos
        Route::post('/hero-slides/bulk-delete', [HeroSlideController::class, 'bulkDelete'])->name('hero-slides.bulk-delete');
        Route::post('/hero-slides/bulk-status', [HeroSlideController::class, 'bulkStatus'])->name('hero-slides.bulk-status');
        Route::post('/videos/bulk-delete', [VideoController::class, 'bulkDelete'])->name('videos.bulk-delete');
        Route::post('/videos/bulk-status', [VideoController::class, 'bulkStatus'])->name('videos.bulk-status');

        // Admin Users (B-10 lifecycle: edit, role, disable, force reset,
        // revoke sessions and reset MFA; all gated by users.manage).
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{id}/status', [UserController::class, 'updateStatus'])->name('users.status');
        Route::post('/users/{id}/force-password-reset', [UserController::class, 'forcePasswordReset'])->name('users.force-password-reset');
        Route::post('/users/{id}/logout-all', [UserController::class, 'logoutAllSessions'])->name('users.logout-all');
        Route::post('/users/{id}/reset-mfa', [UserController::class, 'resetMfa'])->name('users.reset-mfa');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

        // Audit Logs (Compliance & Security)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
        Route::post('/audit-logs/prune', [AuditLogController::class, 'prune'])->name('audit-logs.prune');

        // Collective Batch Operations & Global Search (Command Palette Ctrl + K)
        Route::get('/api/quick-search', [SearchAdminController::class, 'quickSearch'])->name('api.quick-search');
        Route::get('/export/{module}', [DataExchangeController::class, 'export'])->name('export.csv');
        Route::post('/equipment/import-csv', [DataExchangeController::class, 'importEquipment'])->name('equipment.import-csv');
        Route::post('/formtuyendung/bulk-download-zip', [\App\Http\Controllers\Admin\FormtuyendungController::class, 'bulkDownloadCvZip'])->name('formtuyendung.bulk-download-zip');
        Route::post('/projects/bulk-category', [CongtrinhxaydungController::class, 'bulkCategory'])->name('projects.bulk-category');
        Route::post('/news/bulk-category', [NewsController::class, 'bulkCategory'])->name('news.bulk-category');
        Route::post('/batch/regenerate-slugs', [BatchOperationController::class, 'regenerateSlugs'])->name('batch.regenerate-slugs');
        Route::post('/batch/clean-media-urls', [BatchOperationController::class, 'cleanMediaUrls'])->name('batch.clean-media-urls');
    });
});

