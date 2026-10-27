<?php

namespace App\Http\Controllers;

use App\Models\Congtrinhxaydung;
use App\Models\News;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Support\ContentSearch;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        protected SeoPresenter $seoPresenter
    ) {}

    public function index(Request $request)
    {
        $langId = LanguageService::getLanguageId();
        $query = trim((string) $request->input('q'));

        $projects = collect();
        $newsList = collect();

        if ($query) {
            $projects = Congtrinhxaydung::with(['descriptions', 'category'])
                ->whereHas('descriptions', function($q) use ($query) {
                    ContentSearch::apply($q, ['name', 'intro'], $query);
                })->where('status', 1)->take(20)->get();

            $newsList = News::with(['descriptions', 'category'])
                ->whereHas('descriptions', function($q) use ($query) {
                    ContentSearch::apply($q, ['name', 'intro'], $query);
                })->where('status', 1)->take(20)->get();
        }

        $seo = $this->seoPresenter->forSearch($query, $langId);

        return view('frontend.search', compact('seo', 'query', 'projects', 'newsList', 'langId'));
    }
}
