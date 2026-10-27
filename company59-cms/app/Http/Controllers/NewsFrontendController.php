<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\News;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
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
        // B-13: the route also carries {locale}; read the named route value.
        $slug = (string) (request()->route('slug') ?: $slug);
        $langId = LanguageService::getLanguageId();

        // 1. Canonical slug: one indexed lookup, no full-table loop (B-08).
        $news = SlugService::findBySlug(
            SlugService::NEWS,
            $slug,
            ['descriptions', 'category', 'images']
        );

        if ($news !== null) {
            return $this->render($news, $langId);
        }

        // 2. Legacy numeric id or `<slug>-<id>` / `<id>-<slug>` -> 301.
        $legacyId = SlugService::legacyId($slug);

        if ($legacyId !== null) {
            $news = News::with(['descriptions', 'category', 'images'])
                ->where('status', 1)
                ->find($legacyId);

            if ($news !== null) {
                return SlugService::canonicalRedirect($news, null, locale_prefix()) ?? $this->render($news, $langId);
            }
        }

        // 3. Legacy OpenCart url_alias under the detail prefix -> 301.
        $news = SlugService::findByLegacyAlias(SlugService::NEWS, $slug);

        if ($news !== null) {
            return SlugService::canonicalRedirect($news, null, locale_prefix()) ?? $this->render($news, $langId);
        }

        // 4. A direct hit on an old redirect row's target path -> 301.
        $news = SlugService::findByRedirectTarget(SlugService::NEWS, '/tin-tuc/'.$slug);

        if ($news !== null) {
            return SlugService::canonicalRedirect($news, null, locale_prefix()) ?? $this->render($news, $langId);
        }

        // 5. A category slug still lands on the filtered list.
        $category = Category::where('module_type', 'news')
            ->where('status', 1)
            ->where('slug', $slug)
            ->first();

        if ($category !== null) {
            return redirect()->route('news.index', ['cat' => $category->slug]);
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
