<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Services\SlugResolutionService;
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
        $langId = LanguageService::getLanguageId();

        $resolution = SlugResolutionService::resolve(
            SlugService::PROJECT,
            $slug,
            ['descriptions', 'category.descriptions', 'images']
        );

        if ($resolution->entity instanceof Congtrinhxaydung) {
            return $resolution->redirect ?? $this->render($resolution->entity, $langId);
        }

        if ($resolution->redirect !== null) {
            return $resolution->redirect;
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
