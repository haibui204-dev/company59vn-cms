<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\News;
use App\Services\LanguageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class NewsFrontendController extends Controller
{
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

        return view('frontend.news.danh-sach', compact('newsList', 'categories', 'hotNews', 'catSlug', 'langId'));
    }

    public function show($idOrSlug)
    {
        $langId = LanguageService::getLanguageId();
        $news = null;

        // 1. Exact numeric ID match
        if (is_numeric($idOrSlug)) {
            $news = News::with(['descriptions', 'category', 'images'])->where('status', 1)->where('news_id', (int)$idOrSlug)->first();
        }

        // 2. Trailing or leading ID suffix in slug (e.g. "slug-8" or "8-slug")
        if (!$news && preg_match('/(?:^(\d+)-|-(\d+)$)/', $idOrSlug, $m)) {
            $extractedId = !empty($m[1]) ? (int)$m[1] : (int)$m[2];
            $news = News::with(['descriptions', 'category', 'images'])->where('status', 1)->where('news_id', $extractedId)->first();
        }

        // 3. OpenCart SEO alias match in url_alias_description table
        if (!$news && Schema::hasTable('url_alias_description')) {
            $alias = DB::table('url_alias_description')->where('link_than_thien', $idOrSlug)->first();
            if ($alias && preg_match('/news_id=(\d+)/', $alias->query, $match)) {
                $news = News::with(['descriptions', 'category', 'images'])->where('status', 1)->where('news_id', (int)$match[1])->first();
            }
        }

        // 4. Match against target_path in redirects table
        if (!$news && Schema::hasTable('redirects')) {
            $redir = DB::table('redirects')
                ->where(function ($q) use ($idOrSlug) {
                    $q->where('target_path', '/tin-tuc/' . $idOrSlug)
                      ->orWhere('target_path', $idOrSlug);
                })
                ->where('is_active', true)
                ->first();

            if ($redir && preg_match('/(?:news_id=|(?:\/tin-tuc\/))(\d+)/', $redir->source_path, $match)) {
                $news = News::with(['descriptions', 'category', 'images'])->where('status', 1)->where('news_id', (int)$match[1])->first();
            }
        }

        // 5. Match against news title slugs (Vietnamese or English)
        if (!$news) {
            $allActive = News::with(['descriptions', 'category', 'images'])->where('status', 1)->get();
            foreach ($allActive as $candidate) {
                foreach ($candidate->descriptions as $desc) {
                    if (Str::slug($desc->name) === $idOrSlug || Str::slug($desc->name, '-') === $idOrSlug) {
                        $news = $candidate;
                        break 2;
                    }
                }
            }
        }

        // 6. Check if idOrSlug is a Category slug/name
        if (!$news) {
            $category = Category::where('module_type', 'news')
                ->where('status', 1)
                ->where('slug', $idOrSlug)
                ->first();

            if (!$category) {
                $allCats = Category::where('module_type', 'news')->where('status', 1)->with('descriptions')->get();
                foreach ($allCats as $c) {
                    foreach ($c->descriptions as $cd) {
                        if (Str::slug($cd->name) === $idOrSlug) {
                            $category = $c;
                            break 2;
                        }
                    }
                }
            }

            if ($category) {
                return redirect()->route('news.index', ['cat' => $category->slug]);
            }
        }

        if (!$news) {
            abort(404);
        }

        $news->increment('viewed');

        $relatedNews = News::with('descriptions')
            ->where('status', 1)
            ->where('category_id', $news->category_id)
            ->where('news_id', '!=', $news->news_id)
            ->take(3)->get();

        return view('frontend.news.chi-tiet', compact('news', 'relatedNews', 'langId'));
    }
}
