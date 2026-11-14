<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\News;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Services\SlugResolutionService;
use App\Services\SlugService;
use App\Services\ViewCounterService;
use Illuminate\Http\Request;

class NewsFrontendController extends Controller
{
    public function __construct(
        protected ViewCounterService $viewCounter,
        protected SeoPresenter $seoPresenter
    ) {}

    public function index(Request $request)
    {
        $langId = LanguageService::getLanguageId();
        $catSlug = $request->input('cat');

        $categories = Category::where('module_type', 'news')->where('status', 1)->get();
        $query = News::with(['descriptions', 'category'])->where('status', 1);

        if ($catSlug) {
            $cat = Category::where('slug', $catSlug)->first();
            if ($cat) {
                $query->where('category_id', $cat->category_id);
            }
        }

        $newsList = $query->orderBy('sort_order', 'asc')->paginate(9);
        $hotNews = News::with('descriptions')->where('status', 1)->where('tinhot', 1)->take(5)->get();
        $seo = $this->seoPresenter->forListing(
            'news.index',
            $langId,
            is_string($catSlug) ? $catSlug : null,
            $newsList->currentPage()
        );

        return view('frontend.news.danh-sach', compact('seo', 'newsList', 'categories', 'hotNews', 'catSlug', 'langId'));
    }

    public function show(string $slug)
    {
        $langId = LanguageService::getLanguageId();

        $resolution = SlugResolutionService::resolve(
            SlugService::NEWS,
            $slug,
            ['descriptions', 'category', 'images']
        );

        if ($resolution->entity instanceof News) {
            return $resolution->redirect ?? $this->render($resolution->entity, $langId);
        }

        if ($resolution->redirect !== null) {
            return $resolution->redirect;
        }

        abort(404);
    }

    private function render(News $news, int $langId)
    {
        $this->viewCounter->incrementViewed($news);

        $relatedNews = News::with('descriptions')
            ->where('status', 1)
            ->where('category_id', $news->category_id)
            ->where('news_id', '!=', $news->news_id)
            ->take(3)->get();

        $seo = $this->seoPresenter->forEntity(SlugService::NEWS, $news, $langId);

        return view('frontend.news.chi-tiet', compact('seo', 'news', 'relatedNews', 'langId'));
    }
}
