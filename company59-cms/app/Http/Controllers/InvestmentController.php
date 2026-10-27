<?php

namespace App\Http\Controllers;

use App\Models\Duandautu;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Services\SlugService;
use App\Services\ViewCounterService;

class InvestmentController extends Controller
{
    public function __construct(
        protected ViewCounterService $viewCounter,
        protected SeoPresenter $seoPresenter
    ) {}

    public function index()
    {
        $langId = LanguageService::getLanguageId();
        $investments = Duandautu::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->paginate(6);
        $seo = $this->seoPresenter->forListing('investments.index', $langId, null, $investments->currentPage());

        return view('frontend.investments.du-an', compact('seo', 'investments', 'langId'));
    }

    public function show(string $slug)
    {
        // B-13: the route also carries {locale}; read the named route value.
        $slug = (string) (request()->route('slug') ?: $slug);
        $langId = LanguageService::getLanguageId();

        // 1. Canonical slug: one indexed lookup, no full-table loop (B-08).
        $investment = SlugService::findBySlug(
            SlugService::INVESTMENT,
            $slug,
            ['descriptions', 'images']
        );

        if ($investment !== null) {
            return $this->render($investment, $langId);
        }

        // 2. Legacy numeric id or `<slug>-<id>` / `<id>-<slug>` -> 301.
        $legacyId = SlugService::legacyId($slug);

        if ($legacyId !== null) {
            $investment = Duandautu::with(['descriptions', 'images'])
                ->where('status', 1)
                ->find($legacyId);

            if ($investment !== null) {
                return SlugService::canonicalRedirect($investment, null, locale_prefix()) ?? $this->render($investment, $langId);
            }
        }

        // 3. Legacy OpenCart url_alias under the detail prefix -> 301.
        $investment = SlugService::findByLegacyAlias(SlugService::INVESTMENT, $slug);

        if ($investment !== null) {
            return SlugService::canonicalRedirect($investment, null, locale_prefix()) ?? $this->render($investment, $langId);
        }

        // 4. A direct hit on an old redirect row's target path -> 301.
        $investment = SlugService::findByRedirectTarget(SlugService::INVESTMENT, '/du-an-dau-tu/'.$slug);

        if ($investment !== null) {
            return SlugService::canonicalRedirect($investment, null, locale_prefix()) ?? $this->render($investment, $langId);
        }

        abort(404);
    }

    private function render(Duandautu $investment, int $langId)
    {
        $this->viewCounter->incrementViewed($investment);

        $seo = $this->seoPresenter->forEntity(SlugService::INVESTMENT, $investment, $langId);

        return view('frontend.investments.chi-tiet', compact('seo', 'investment', 'langId'));
    }
}
