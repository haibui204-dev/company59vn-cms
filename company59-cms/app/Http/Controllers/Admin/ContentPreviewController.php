<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Congtrinhxaydung;
use App\Models\News;
use App\Services\LanguageService;
use App\Services\SeoPresenter;
use App\Services\SlugService;
use Illuminate\Http\Response;

/**
 * B-16: authenticated draft preview for the project and news editors.
 *
 * The public controllers only resolve `where('status', 1)`, so a draft can
 * never leak through the existing detail routes. This controller loads the row
 * by primary key for an authenticated admin (the route group enforces B-05
 * `content.view`), renders the same frontend detail view, and marks the
 * response noindex/no-store so neither a crawler nor a shared cache keeps it.
 *
 * Preview never increments the view counter.
 */
class ContentPreviewController extends Controller
{
    public function __construct(
        protected SeoPresenter $seoPresenter
    ) {}

    public function news(int $id): Response
    {
        $news = News::with(['descriptions', 'category', 'images'])->findOrFail($id);
        $langId = LanguageService::getLanguageId();

        $seo = $this->seoPresenter->forPreview(
            SlugService::NEWS,
            $news,
            $langId,
            route('admin.previews.news', $news->news_id)
        );

        $relatedNews = $news->category_id
            ? News::with('descriptions')
                ->where('status', 1)
                ->where('category_id', $news->category_id)
                ->where('news_id', '!=', $news->news_id)
                ->take(3)
                ->get()
            : News::newCollection();

        return $this->renderPreview('frontend.news.chi-tiet', [
            'seo' => $seo,
            'news' => $news,
            'relatedNews' => $relatedNews,
            'langId' => $langId,
            'previewNotice' => $this->notice((int) $news->status),
        ]);
    }

    public function project(int $id): Response
    {
        $project = Congtrinhxaydung::with(['descriptions', 'category', 'images'])->findOrFail($id);
        $langId = LanguageService::getLanguageId();

        $seo = $this->seoPresenter->forPreview(
            SlugService::PROJECT,
            $project,
            $langId,
            route('admin.previews.projects', $project->congtrinhxaydung_id)
        );

        $relatedProjects = $project->category_id
            ? Congtrinhxaydung::with(['descriptions', 'category.descriptions'])
                ->where('status', 1)
                ->where('category_id', $project->category_id)
                ->where('congtrinhxaydung_id', '!=', $project->congtrinhxaydung_id)
                ->take(3)
                ->get()
            : Congtrinhxaydung::newCollection();

        return $this->renderPreview('frontend.projects.chi-tiet', [
            'seo' => $seo,
            'project' => $project,
            'relatedProjects' => $relatedProjects,
            'langId' => $langId,
            'previewNotice' => $this->notice((int) $project->status),
        ]);
    }

    private function notice(int $status): string
    {
        return $status === 1
            ? 'Chế độ xem trước: nội dung đã xuất bản. Trang xem trước không được lập chỉ mục (noindex).'
            : 'Chế độ xem trước: bản nháp chưa xuất bản. Trang này không được lập chỉ mục (noindex).';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderPreview(string $view, array $data): Response
    {
        return response()
            ->view($view, $data)
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Cache-Control', 'no-store, private, max-age=0, must-revalidate')
            ->header('Pragma', 'no-cache');
    }
}
