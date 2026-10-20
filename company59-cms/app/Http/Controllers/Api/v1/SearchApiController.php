<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Congtrinhxaydung;
use App\Models\News;
use App\Models\Recruitment;
use App\Services\LanguageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchApiController extends Controller
{
    /**
     * Sitewide multi-model search across Projects, News, and Recruitment.
     */
    public function index(Request $request): JsonResponse
    {
        $query = trim((string)$request->input('q', ''));
        $langId = LanguageService::getLanguageId();

        if (empty($query)) {
            return ApiResponse::success([
                'query'       => '',
                'total_hits'  => 0,
                'projects'    => [],
                'news'        => [],
                'careers'     => [],
            ], ['message' => 'Vui lòng cung cấp từ khóa tìm kiếm.']);
        }

        $escapedQuery = addcslashes($query, '%_\\');

        $projects = Congtrinhxaydung::with(['descriptions', 'category.descriptions'])
            ->where('status', 1)
            ->whereHas('descriptions', function ($q) use ($escapedQuery) {
                $q->where('name', 'like', "%{$escapedQuery}%")
                  ->orWhere('intro', 'like', "%{$escapedQuery}%");
            })
            ->take(15)
            ->get()
            ->map(function ($p) use ($langId) {
                $desc = $p->description($langId) ?: $p->description(1);
                return [
                    'id'          => $p->congtrinhxaydung_id,
                    'type'        => 'project',
                    'name'        => $desc->name ?? '',
                    'intro'       => $desc->intro ?? '',
                    'image'       => $p->image ? url($p->image) : null,
                    'category'    => $p->category ? ($p->category->description($langId)->name ?? '') : null,
                    'url'         => url('cong-trinh/' . $p->congtrinhxaydung_id),
                ];
            });

        $newsList = News::with(['descriptions', 'category.descriptions'])
            ->where('status', 1)
            ->whereHas('descriptions', function ($q) use ($escapedQuery) {
                $q->where('name', 'like', "%{$escapedQuery}%")
                  ->orWhere('intro', 'like', "%{$escapedQuery}%");
            })
            ->take(15)
            ->get()
            ->map(function ($n) use ($langId) {
                $desc = $n->description($langId) ?: $n->description(1);
                return [
                    'id'          => $n->news_id,
                    'type'        => 'news',
                    'title'       => $desc->name ?? '',
                    'intro'       => $desc->intro ?? '',
                    'image'       => $n->image ? url($n->image) : null,
                    'category'    => $n->category ? ($n->category->description($langId)->name ?? '') : null,
                    'published_at'=> $n->created_at ? $n->created_at->toISOString() : null,
                    'url'         => url('tin-tuc/' . $n->news_id),
                ];
            });

        $careers = Recruitment::with('descriptions')
            ->where('status', 1)
            ->whereHas('descriptions', function ($q) use ($escapedQuery) {
                $q->where('title', 'like', "%{$escapedQuery}%")
                  ->orWhere('department', 'like', "%{$escapedQuery}%")
                  ->orWhere('description', 'like', "%{$escapedQuery}%");
            })
            ->take(15)
            ->get()
            ->map(function ($c) use ($langId) {
                $desc = $c->description($langId) ?: $c->description(1);
                return [
                    'id'          => $c->recruitment_id,
                    'type'        => 'career',
                    'title'       => $desc->title ?? '',
                    'department'  => $desc->department ?? '',
                    'location'    => $c->work_location,
                    'deadline'    => $c->deadline,
                    'url'         => url('tuyen-dung'),
                ];
            });

        $totalHits = $projects->count() + $newsList->count() + $careers->count();

        return ApiResponse::success([
            'query'       => $query,
            'total_hits'  => $totalHits,
            'projects'    => $projects,
            'news'        => $newsList,
            'careers'     => $careers,
        ], ['message' => "Tìm thấy {$totalHits} kết quả phù hợp với '{$query}'."]);
    }
}
