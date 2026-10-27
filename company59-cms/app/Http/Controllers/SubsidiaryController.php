<?php

namespace App\Http\Controllers;

use App\Models\Congtythanhvien;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Services\SlugService;

class SubsidiaryController extends Controller
{
    public function __construct(
        protected SeoPresenter $seoPresenter
    ) {}

    public function index()
    {
        $langId = LanguageService::getLanguageId();
        $subsidiaries = Congtythanhvien::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->get();
        $seo = $this->seoPresenter->forPage('subsidiaries.index', $langId);

        return view('frontend.subsidiaries.danh-sach', compact('seo', 'subsidiaries', 'langId'));
    }

    public function show(string $slug)
    {
        // B-13: the route also carries {locale}; read the named route value.
        $slug = (string) (request()->route('slug') ?: $slug);
        $langId = LanguageService::getLanguageId();

        // 1. Canonical slug: one indexed lookup, no full-table loop (B-08).
        $subsidiary = SlugService::findBySlug(
            SlugService::SUBSIDIARY,
            $slug,
            ['descriptions']
        );

        if ($subsidiary !== null) {
            return $this->render($subsidiary, $langId);
        }

        // 2. Legacy numeric id or `<slug>-<id>` / `<id>-<slug>` -> 301.
        $legacyId = SlugService::legacyId($slug);

        if ($legacyId !== null) {
            $subsidiary = Congtythanhvien::with('descriptions')
                ->where('status', 1)
                ->find($legacyId);

            if ($subsidiary !== null) {
                return SlugService::canonicalRedirect($subsidiary, null, locale_prefix()) ?? $this->render($subsidiary, $langId);
            }
        }

        // 3. Legacy OpenCart url_alias under the detail prefix -> 301.
        $subsidiary = SlugService::findByLegacyAlias(SlugService::SUBSIDIARY, $slug);

        if ($subsidiary !== null) {
            return SlugService::canonicalRedirect($subsidiary, null, locale_prefix()) ?? $this->render($subsidiary, $langId);
        }

        // 4. A direct hit on an old redirect row's target path -> 301.
        $subsidiary = SlugService::findByRedirectTarget(SlugService::SUBSIDIARY, '/cong-ty-thanh-vien/'.$slug);

        if ($subsidiary !== null) {
            return SlugService::canonicalRedirect($subsidiary, null, locale_prefix()) ?? $this->render($subsidiary, $langId);
        }

        abort(404);
    }

    private function render(Congtythanhvien $subsidiary, int $langId)
    {
        $seo = $this->seoPresenter->forEntity(SlugService::SUBSIDIARY, $subsidiary, $langId);

        return view('frontend.subsidiaries.chi-tiet', compact('seo', 'subsidiary', 'langId'));
    }
}
