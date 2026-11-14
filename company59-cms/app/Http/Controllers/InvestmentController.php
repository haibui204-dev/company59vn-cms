<?php

namespace App\Http\Controllers;

use App\Models\Duandautu;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Services\SlugResolutionService;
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
        $langId = LanguageService::getLanguageId();

        $resolution = SlugResolutionService::resolve(
            SlugService::INVESTMENT,
            $slug,
            ['descriptions', 'images']
        );

        if ($resolution->entity instanceof Duandautu) {
            return $resolution->redirect ?? $this->render($resolution->entity, $langId);
        }

        if ($resolution->redirect !== null) {
            return $resolution->redirect;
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
