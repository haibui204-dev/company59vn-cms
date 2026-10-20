<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\NewsStoreRequest;
use App\Http\Requests\Admin\NewsUpdateRequest;
use App\Models\Category;
use App\Models\News;
use App\Models\NewsDescription;
use App\Models\UrlAliasDescription;
use App\Services\BulkActionService;
use App\Services\NewsService;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    use AuthorizesDestructiveActions;
    public function __construct(
        protected NewsService $newsService
    ) {}

    public function index(Request $request)
    {
        $catId = $request->input('category_id');
        $query = News::with(['descriptions', 'category.descriptions']);

        if ($catId) {
            $query->where('category_id', $catId);
        }

        $newsList = $query->orderBy('sort_order', 'asc')->paginate(15);
        $categories = Category::with('descriptions')
            ->where(function ($q) {
                $q->where('module_type', 'news')->orWhere('module_type', 'tin-tuc');
            })
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        return view('admin.news.index', compact('newsList', 'categories', 'catId'));
    }

    public function create()
    {
        $categories = Category::with('descriptions')
            ->where(function ($q) {
                $q->where('module_type', 'news')->orWhere('module_type', 'tin-tuc');
            })
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        if ($categories->isEmpty()) {
            $defaultCat = Category::firstOrCreate(
                ['category_id' => 5],
                ['parent_id' => 0, 'module_type' => 'news', 'slug' => 'tin-cong-ty', 'sort_order' => 1, 'status' => 1]
            );
            \App\Models\CategoryDescription::firstOrCreate(
                ['category_id' => $defaultCat->category_id, 'language_id' => 1],
                ['name' => 'Tin tức Công ty']
            );
            \App\Models\CategoryDescription::firstOrCreate(
                ['category_id' => $defaultCat->category_id, 'language_id' => 2],
                ['name' => 'Company News']
            );

            $categories = Category::with('descriptions')
                ->where('module_type', 'news')
                ->where('status', 1)
                ->get();
        }

        return view('admin.news.form', compact('categories'));
    }

    public function store(NewsStoreRequest $request)
    {
        $this->newsService->createNews($request->validated());

        return redirect()->route('admin.news.index')->with('success', 'Bài viết tin tức đã được tạo thành công!');
    }

    public function edit($id)
    {
        $news = News::with(['descriptions', 'images'])->where('news_id', $id)->firstOrFail();
        $categories = Category::with('descriptions')
            ->where(function ($q) {
                $q->where('module_type', 'news')->orWhere('module_type', 'tin-tuc');
            })
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        if ($categories->isEmpty()) {
            $categories = Category::with('descriptions')->where('status', 1)->get();
        }

        return view('admin.news.edit', compact('news', 'categories'));
    }

    public function update(NewsUpdateRequest $request, $id)
    {
        $this->newsService->updateNews($id, $request->validated());

        return redirect()->route('admin.news.index')->with('success', 'Bài viết đã được cập nhật!');
    }

    public function destroy($id)
    {
        $this->newsService->deleteNews($id);

        return redirect()->back()->with('success', 'Đã xóa bài viết.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            News::class,
            $request->input('ids'),
            'news_id',
            function (News $news) {
                \App\Models\NewsImage::where('news_id', $news->news_id)->delete();
                NewsDescription::where('news_id', $news->news_id)->delete();
                UrlAliasDescription::where('query', 'LIKE', "%news_id={$news->news_id}%")->delete();
            },
            'bài viết tin tức'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.news.index')->with('success', $result['message']);
    }

    public function bulkStatus(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $this->authorizeDestructive();
        $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer',
            'status' => 'required|integer|in:0,1',
        ]);

        $result = $bulkService->executeBulkStatusToggle(
            News::class,
            $request->input('ids'),
            (int) $request->input('status'),
            'status',
            'news_id',
            'bài viết tin tức'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.news.index')->with('success', $result['message']);
    }

    public function bulkCategory(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $this->authorizeDestructive();
        $request->validate([
            'ids'         => 'required|array|min:1',
            'ids.*'       => 'integer',
            'category_id' => 'required|integer|min:1',
        ], [
            'ids.required'         => 'Vui lòng chọn ít nhất một bài viết.',
            'category_id.required' => 'Vui lòng chọn danh mục đích.',
        ]);

        $result = $bulkService->executeBulkCategoryTransfer(
            News::class,
            $request->input('ids'),
            (int) $request->input('category_id'),
            'news_id',
            'category_id',
            'bài viết tin tức'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.news.index')->with('success', $result['message']);
    }
}

