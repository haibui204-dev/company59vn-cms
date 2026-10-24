<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\ContactFrontendController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\NewsFrontendController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SubsidiaryController;
use Illuminate\Support\Facades\Route;

// Homepage
Route::get('/', [HomeController::class, 'index'])->name('home');

// Canonical About Pages
Route::redirect('/about', '/gioi-thieu', 301);
Route::get('/gioi-thieu', [AboutController::class, 'gioiThieu'])->name('about');
Route::get('/lich-su-truyen-thong', [AboutController::class, 'lichSu'])->name('about.history');
Route::get('/ban-lanh-dao', [AboutController::class, 'banLanhDao'])->name('about.leadership');
Route::get('/bao-cao-nang-luc', [AboutController::class, 'baoCaoNangLuc'])->name('about.capacity');
Route::get('/nang-luc-thiet-bi', [AboutController::class, 'nangLucThietBi'])->name('about.equipment');

// Canonical Projects
Route::get('/cong-trinh', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/cong-trinh/{id}', [ProjectController::class, 'show'])->name('projects.show');

// Canonical Investments
Route::get('/du-an-dau-tu', [InvestmentController::class, 'index'])->name('investments.index');
Route::get('/du-an-dau-tu/{id}', [InvestmentController::class, 'show'])->name('investments.show');

// Canonical Member Companies / Subsidiaries
Route::get('/cong-ty-thanh-vien', [SubsidiaryController::class, 'index'])->name('subsidiaries.index');
Route::get('/cong-ty-thanh-vien/{id}', [SubsidiaryController::class, 'show'])->name('subsidiaries.show');

// Canonical News & Articles
Route::get('/tin-tuc', [NewsFrontendController::class, 'index'])->name('news.index');
Route::get('/tin-tuc/{id}', [NewsFrontendController::class, 'show'])->name('news.show');

// Canonical Careers
Route::get('/tuyen-dung', [CareerController::class, 'index'])->name('careers.index');
Route::post('/tuyen-dung/nop-ho-so', [CareerController::class, 'apply'])
    ->middleware('throttle:10,1')
    ->name('careers.apply');

// Canonical Contact
Route::get('/lien-he', [ContactFrontendController::class, 'index'])->name('contact.index');
Route::post('/lien-he', [ContactFrontendController::class, 'submit'])
    ->middleware('throttle:10,1')
    ->name('contact.submit');

// Sitewide Search
Route::get('/tim-kiem', [SearchController::class, 'index'])->name('search');

// Dynamic XML Sitemap
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

// Interactive API Documentation (OpenAPI 3.0 / Swagger UI)
// Gated: only available in local/testing or to authenticated superadmins.
$docsGate = function () {
    if (in_array(config('app.env'), ['local', 'testing'], true)) {
        return;
    }
    if (auth()->check() && auth()->user()->role === 'superadmin') {
        return;
    }
    abort(404);
};
Route::get('/api/docs', function () use ($docsGate) {
    $docsGate();
    return view('api.docs');
})->name('api.docs');

Route::get('/api/openapi.yaml', function () use ($docsGate) {
    $docsGate();
    $path = base_path('../docs/api/openapi.yaml');
    if (!file_exists($path)) {
        $path = base_path('docs/api/openapi.yaml');
    }
    if (file_exists($path)) {
        return response(file_get_contents($path), 200, [
            'Content-Type'  => 'text/yaml; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
    abort(404, 'OpenAPI specification file not found.');
})->name('api.openapi');

// Fallback (handled by UrlAliasMiddleware / 404)
Route::fallback(function () {
    abort(404);
});
