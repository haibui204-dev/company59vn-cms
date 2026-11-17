<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\ContactFrontendController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\MediaDownloadController;
use App\Http\Controllers\NewsFrontendController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SubsidiaryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| B-13 locale architecture
|--------------------------------------------------------------------------
|
| Vietnamese is served at the root; every crawlable English page is also
| available under /en (for example /en/tin-tuc). The optional {locale}
| parameter is constrained to "en" and defaults are set by SetLanguage, so
| route() keeps the prefix inside the English tree without duplicating every
| route name. /en does not depend on a session cookie.
|
*/
Route::pattern('locale', 'vi|en');

// Homepage
Route::get('/{locale}', [HomeController::class, 'index'])->name('home');

// Canonical About Pages
Route::redirect('/about', '/gioi-thieu', 301);
Route::redirect('/en/about', '/en/gioi-thieu', 301);
Route::get('/{locale}/gioi-thieu', [AboutController::class, 'gioiThieu'])->name('about');
Route::get('/{locale}/lich-su-truyen-thong', [AboutController::class, 'lichSu'])->name('about.history');
Route::get('/{locale}/ban-lanh-dao', [AboutController::class, 'banLanhDao'])->name('about.leadership');
Route::get('/{locale}/bao-cao-nang-luc', [AboutController::class, 'baoCaoNangLuc'])->name('about.capacity');
Route::get('/{locale}/nang-luc-thiet-bi', [AboutController::class, 'nangLucThietBi'])->name('about.equipment');

// Canonical Projects
Route::get('/{locale}/cong-trinh', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/{locale}/cong-trinh/{slug}', [ProjectController::class, 'show'])
    ->middleware('throttle:public-detail')
    ->name('projects.show');

// Canonical Investments
Route::get('/{locale}/du-an-dau-tu', [InvestmentController::class, 'index'])->name('investments.index');
Route::get('/{locale}/du-an-dau-tu/{slug}', [InvestmentController::class, 'show'])
    ->middleware('throttle:public-detail')
    ->name('investments.show');

// Canonical Member Companies / Subsidiaries
Route::get('/{locale}/cong-ty-thanh-vien', [SubsidiaryController::class, 'index'])->name('subsidiaries.index');
Route::get('/{locale}/cong-ty-thanh-vien/{slug}', [SubsidiaryController::class, 'show'])
    ->middleware('throttle:public-detail')
    ->name('subsidiaries.show');

// Canonical News & Articles
Route::get('/{locale}/tin-tuc', [NewsFrontendController::class, 'index'])->name('news.index');
Route::get('/{locale}/tin-tuc/{slug}', [NewsFrontendController::class, 'show'])
    ->middleware('throttle:public-detail')
    ->name('news.show');

// Canonical Careers
Route::get('/{locale}/tuyen-dung', [CareerController::class, 'index'])->name('careers.index');
Route::post('/{locale}/tuyen-dung/nop-ho-so', function () {
    abort(410, 'Vui lòng gửi CV qua tuyendung@company59.vn / Please send CV to tuyendung@company59.vn.');
})->name('careers.apply');

// Canonical Contact
Route::get('/{locale}/lien-he', [ContactFrontendController::class, 'index'])->name('contact.index');
Route::post('/{locale}/lien-he', [ContactFrontendController::class, 'submit'])
    ->middleware(['throttle:10,1', 'public.challenge'])
    ->name('contact.submit');

// B-14: public privacy notice. B-13 keeps it inside both locale trees so the
// language switch and its canonical never point at a 404.
Route::get('/{locale}/chinh-sach-bao-mat', function () {
    return view('frontend.privacy');
})->name('privacy');

// Sitewide Search (noindex, follow — see SeoPresenter::forSearch()).
Route::get('/{locale}/tim-kiem', [SearchController::class, 'index'])->name('search');

// Dynamic XML Sitemap (single canonical index; hreflang lives inside it).
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

// Media-library PDF delivery: always an attachment, never inline/nosniffed.
Route::get('/media/{uuid}/download', [MediaDownloadController::class, 'show'])
    ->whereUuid('uuid')
    ->name('media.download');

// Interactive API Documentation (OpenAPI 3.0 / Swagger UI)
// Gated: only available in local/testing or to authenticated superadmins.
$docsGate = function () {
    if (in_array(config('app.env'), ['local', 'testing'], true)) {
        return;
    }
    if (\App\Support\AdminPermissions::allows(auth()->user(), 'api.docs.view')) {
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
