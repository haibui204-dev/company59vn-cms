<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Services\LanguageService;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $langId = LanguageService::getLanguageId();
        $catSlug = $request->input('cat');

        $categories = Category::with('descriptions')
            ->where('module_type', 'congtrinhxaydung')
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        $query = Congtrinhxaydung::with(['descriptions', 'category.descriptions', 'images'])->where('status', 1);

        if ($catSlug) {
            $cat = Category::where('slug', $catSlug)->first();
            if ($cat) {
                $query->where('category_id', $cat->category_id);
            }
        }

        $projects = $query->orderBy('sort_order', 'asc')->paginate(9)->withQueryString();

        return view('frontend.projects.cong-trinh', compact('projects', 'categories', 'catSlug', 'langId'));
    }

    public function show($idOrSlug)
    {
        $langId = LanguageService::getLanguageId();
        $project = null;

        // 1. Exact numeric ID match
        if (is_numeric($idOrSlug)) {
            $project = Congtrinhxaydung::with(['descriptions', 'category.descriptions', 'images'])
                ->where('status', 1)
                ->where('congtrinhxaydung_id', (int)$idOrSlug)
                ->first();
        }

        // 2. Trailing or leading ID suffix in slug (e.g. "slug-8" or "8-slug")
        if (!$project && preg_match('/(?:^(\d+)-|-(\d+)$)/', $idOrSlug, $m)) {
            $extractedId = !empty($m[1]) ? (int)$m[1] : (int)$m[2];
            $project = Congtrinhxaydung::with(['descriptions', 'category.descriptions', 'images'])
                ->where('status', 1)
                ->where('congtrinhxaydung_id', $extractedId)
                ->first();
        }

        // 3. OpenCart SEO alias match in url_alias_description table
        if (!$project && \Illuminate\Support\Facades\Schema::hasTable('url_alias_description')) {
            $alias = \Illuminate\Support\Facades\DB::table('url_alias_description')->where('link_than_thien', $idOrSlug)->first();
            if ($alias && preg_match('/congtrinhxaydung_id=(\d+)/', $alias->query, $match)) {
                $project = Congtrinhxaydung::with(['descriptions', 'category.descriptions', 'images'])
                    ->where('status', 1)
                    ->where('congtrinhxaydung_id', (int)$match[1])
                    ->first();
            }
        }

        // 4. Match against target_path in redirects table
        if (!$project && \Illuminate\Support\Facades\Schema::hasTable('redirects')) {
            $redir = \Illuminate\Support\Facades\DB::table('redirects')
                ->where(function ($q) use ($idOrSlug) {
                    $q->where('target_path', '/cong-trinh/' . $idOrSlug)
                      ->orWhere('target_path', $idOrSlug);
                })
                ->where('is_active', true)
                ->first();

            if ($redir && preg_match('/(?:congtrinhxaydung_id=|(?:\/cong-trinh-xay-dung\/)|(?:\/cong-trinh\/))(\d+)/', $redir->source_path, $match)) {
                $project = Congtrinhxaydung::with(['descriptions', 'category.descriptions', 'images'])
                    ->where('status', 1)
                    ->where('congtrinhxaydung_id', (int)$match[1])
                    ->first();
            }
        }

        // 5. Match against project name slugs (Vietnamese or English)
        if (!$project) {
            $allActive = Congtrinhxaydung::with(['descriptions', 'category.descriptions', 'images'])->where('status', 1)->get();
            foreach ($allActive as $candidate) {
                foreach ($candidate->descriptions as $desc) {
                    if (\Illuminate\Support\Str::slug($desc->name) === $idOrSlug || \Illuminate\Support\Str::slug($desc->name, '-') === $idOrSlug) {
                        $project = $candidate;
                        break 2;
                    }
                }
            }
        }

        // 6. Check if idOrSlug is a Category slug/name
        if (!$project) {
            $category = Category::where('module_type', 'congtrinhxaydung')
                ->where('status', 1)
                ->where('slug', $idOrSlug)
                ->first();

            if (!$category) {
                $allCats = Category::where('module_type', 'congtrinhxaydung')->where('status', 1)->with('descriptions')->get();
                foreach ($allCats as $c) {
                    foreach ($c->descriptions as $cd) {
                        if (\Illuminate\Support\Str::slug($cd->name) === $idOrSlug) {
                            $category = $c;
                            break 2;
                        }
                    }
                }
            }

            if ($category) {
                return redirect()->route('projects.index', ['cat' => $category->slug]);
            }
        }

        if (!$project) {
            abort(404);
        }

        $project->increment('viewed');

        $relatedProjects = Congtrinhxaydung::with(['descriptions', 'category.descriptions'])
            ->where('status', 1)
            ->where('category_id', $project->category_id)
            ->where('congtrinhxaydung_id', '!=', $project->congtrinhxaydung_id)
            ->take(3)->get();

        return view('frontend.projects.chi-tiet', compact('project', 'relatedProjects', 'langId'));
    }
}
