<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsStoreRequest;
use App\Http\Requests\Admin\NewsUpdateRequest;
use App\Http\Resources\NewsResource;
use App\Http\Responses\ApiResponse;
use App\Services\NewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsApiController extends Controller
{
    public function __construct(
        protected NewsService $newsService
    ) {}

    /**
     * List public news articles.
     */
    public function index(Request $request): JsonResponse
    {
        $catSlug = $request->query('category');
        $perPage = (int) $request->query('per_page', 9);

        $news = $this->newsService->getPublicNews($catSlug, $perPage);
        $hotNews = $this->newsService->getHotNews(5);

        return ApiResponse::success(
            [
                'items'    => NewsResource::collection($news->items()),
                'hot_news' => NewsResource::collection($hotNews),
            ],
            [
                'current_page' => $news->currentPage(),
                'last_page'    => $news->lastPage(),
                'per_page'     => $news->perPage(),
                'total'        => $news->total(),
            ]
        );
    }

    /**
     * Get single news article detail.
     */
    public function show(int $id): JsonResponse
    {
        $news = $this->newsService->getNewsDetail($id);
        $related = $this->newsService->getRelatedNews($news, 3);

        return ApiResponse::success([
            'news'         => new NewsResource($news),
            'related_news' => NewsResource::collection($related),
        ]);
    }

    /**
     * Create news article (Authenticated Admin).
     */
    public function store(NewsStoreRequest $request): JsonResponse
    {
        $news = $this->newsService->createNews($request->validated());

        return ApiResponse::success(
            new NewsResource($news),
            ['message' => 'Bài viết tin tức đã được tạo thành công.'],
            201
        );
    }

    /**
     * Update news article (Authenticated Admin).
     */
    public function update(NewsUpdateRequest $request, int $id): JsonResponse
    {
        $news = $this->newsService->updateNews($id, $request->validated());

        return ApiResponse::success(
            new NewsResource($news),
            ['message' => 'Bài viết đã được cập nhật thành công.']
        );
    }

    /**
     * Delete news article (Authenticated Admin).
     */
    public function destroy(int $id): JsonResponse
    {
        $this->newsService->deleteNews($id);

        return ApiResponse::success(
            null,
            ['message' => 'Đã xóa bài viết thành công.']
        );
    }
}
