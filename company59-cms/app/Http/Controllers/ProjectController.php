<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Services\SlugService;
use App\Services\ViewCounterService;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(
        protected ViewCounterService $viewCounter,
        protected SeoPresenter $seoPresenter
    ) {}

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
        $seo = $this->seoPresenter->forListing(
            'projects.index',
            $langId,
            is_string($catSlug) ? $catSlug : null,
            $projects->currentPage()
        );

        return view('frontend.projects.cong-trinh', compact('seo', 'projects', 'categories', 'catSlug', 'langId'));
    }

    public function show(string $slug)
    {
        // B-13: the route also carries {locale}, so Laravel's positional
        // resolution can pass the locale first. Read the named route value.
        $slug = (string) (request()->route('slug') ?: $slug);
        $langId = LanguageService::getLanguageId();

        // 1. Canonical slug: one indexed lookup, no full-table loop (B-08).
        $project = SlugService::findBySlug(
            SlugService::PROJECT,
            $slug,
            ['descriptions', 'category.descriptions', 'images']
        );

        if ($project !== null) {
            return $this->render($project, $langId);
        }

        // 2. Legacy numeric id or `<slug>-<id>` / `<id>-<slug>` -> 301.
        $legacyId = SlugService::legacyId($slug);

        if ($legacyId !== null) {
            $project = Congtrinhxaydung::with(['descriptions', 'category.descriptions', 'images'])
                ->where('status', 1)
                ->find($legacyId);

            if ($project !== null) {
                return SlugService::canonicalRedirect($project, null, locale_prefix()) ?? $this->render($project, $langId);
            }
        }

        // 3. Legacy OpenCart url_alias under the detail prefix -> 301.
        $project = SlugService::findByLegacyAlias(SlugService::PROJECT, $slug);

        if ($project !== null) {
            return SlugService::canonicalRedirect($project, null, locale_prefix()) ?? $this->render($project, $langId);
        }

        // 4. A direct hit on an old redirect row's target path -> 301.
        $project = SlugService::findByRedirectTarget(SlugService::PROJECT, '/cong-trinh/'.$slug);

        if ($project !== null) {
            return SlugService::canonicalRedirect($project, null, locale_prefix()) ?? $this->render($project, $langId);
        }

        // 5. A category slug still lands on the filtered list.
        $category = Category::where('module_type', 'congtrinhxaydung')
            ->where('status', 1)
            ->where('slug', $slug)
            ->first();

        if ($category !== null) {
            return redirect()->route('projects.index', ['cat' => $category->slug]);
        }

        abort(404);
    }

    private function render(Congtrinhxaydung $project, int $langId)
    {
        $this->viewCounter->incrementViewed($project);

        $relatedProjects = Congtrinhxaydung::with(['descriptions', 'category.descriptions'])
            ->where('status', 1)
            ->where('category_id', $project->category_id)
            ->where('congtrinhxaydung_id', '!=', $project->congtrinhxaydung_id)
            ->take(3)->get();

        $seo = $this->seoPresenter->forEntity(SlugService::PROJECT, $project, $langId);

        return view('frontend.projects.chi-tiet', compact('seo', 'project', 'relatedProjects', 'langId'));
    }
}
