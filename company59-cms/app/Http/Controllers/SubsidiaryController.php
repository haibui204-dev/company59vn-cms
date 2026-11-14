<?php

namespace App\Http\Controllers;

use App\Models\Congtythanhvien;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Services\SlugResolutionService;
use App\Services\SlugService;

class SubsidiaryController extends Controller
{
    public function __construct(
        protected SeoPresenter $seoPresenter
    ) {}

    public function index()
    {
        $langId = LanguageService::getLanguageId();
        $subsidiaries = Congtythanhvien::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->paginate(12)->withQueryString();
        $seo = $this->seoPresenter->forPage('subsidiaries.index', $langId);

        return view('frontend.subsidiaries.danh-sach', compact('seo', 'subsidiaries', 'langId'));
    }

    public function show(string $slug)
    {
        $langId = LanguageService::getLanguageId();

        $resolution = SlugResolutionService::resolve(
            SlugService::SUBSIDIARY,
            $slug,
            ['descriptions']
        );

        if ($resolution->entity instanceof Congtythanhvien) {
            return $resolution->redirect ?? $this->render($resolution->entity, $langId);
        }

        if ($resolution->redirect !== null) {
            return $resolution->redirect;
        }

        abort(404);
    }

    private function render(Congtythanhvien $subsidiary, int $langId)
    {
        $seo = $this->seoPresenter->forEntity(SlugService::SUBSIDIARY, $subsidiary, $langId);

        return view('frontend.subsidiaries.chi-tiet', compact('seo', 'subsidiary', 'langId'));
    }
}
