<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\CategoryStoreRequest;
use App\Http\Requests\Admin\CategoryUpdateRequest;
use App\Models\Category;
use App\Models\CategoryDescription;
use App\Models\Congtrinhxaydung;
use App\Models\News;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index(Request $request)
    {
        $selectedModule = $request->input('module');
        $keyword = $request->input('q');

        $query = Category::with('descriptions');

        if ($selectedModule) {
            $query->where('module_type', $selectedModule);
        }

        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('slug', 'like', "%{$keyword}%")
                  ->orWhereHas('descriptions', function ($dq) use ($keyword) {
                      $dq->where('name', 'like', "%{$keyword}%");
                  });
            });
        }

        $categories = $query->orderBy('module_type', 'asc')->orderBy('sort_order', 'asc')->get();

        // Calculate item counts for each category
        foreach ($categories as $cat) {
            if ($cat->module_type === 'congtrinhxaydung') {
                $cat->items_count = Congtrinhxaydung::where('category_id', $cat->category_id)->count();
            } elseif ($cat->module_type === 'news') {
                $cat->items_count = News::where('category_id', $cat->category_id)->count();
            } else {
                $cat->items_count = 0;
            }
        }

        $moduleTypes = [
            'congtrinhxaydung' => 'Công Trình Xây Dựng',
            'news'             => 'Tin Tức & Hoạt Động',
            'duandautu'        => 'Dự Án Đầu Tư',
            'recruitment'      => 'Tuyển Dụng',
        ];

        return view('admin.categories.index', compact('categories', 'selectedModule', 'keyword', 'moduleTypes'));
    }

    public function create()
    {
        $moduleTypes = [
            'congtrinhxaydung' => 'Công Trình Xây Dựng (congtrinhxaydung)',
            'news'             => 'Tin Tức & Truyền Thông (news)',
            'duandautu'        => 'Dự Án Đầu Tư (duandautu)',
            'recruitment'      => 'Vị Trí Tuyển Dụng (recruitment)',
        ];

        return view('admin.categories.form', compact('moduleTypes'));
    }

    public function store(CategoryStoreRequest $request)
    {
        $rawSlug = $request->input('slug') ?: $request->input('vi_name');
        $slug = Str::slug($rawSlug);

        // Ensure unique slug
        $baseSlug = $slug;
        $counter = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        DB::transaction(function () use ($request, $slug) {
            $cat = Category::create([
                'parent_id'   => $request->input('parent_id', 0),
                'module_type' => $request->input('module_type'),
                'slug'        => $slug,
                'image'       => $request->input('image'),
                'sort_order'  => $request->input('sort_order', 0),
                'status'      => $request->has('status') ? 1 : 0,
            ]);

            CategoryDescription::create([
                'category_id'      => $cat->category_id,
                'language_id'      => 1,
                'name'             => $request->input('vi_name'),
                'description'      => $request->input('vi_description'),
                'meta_title'       => $request->input('vi_meta_title'),
                'meta_description' => $request->input('vi_meta_description'),
            ]);

            CategoryDescription::create([
                'category_id'      => $cat->category_id,
                'language_id'      => 2,
                'name'             => $request->input('en_name') ?: $request->input('vi_name'),
                'description'      => $request->input('en_description'),
                'meta_title'       => $request->input('en_meta_title'),
                'meta_description' => $request->input('en_meta_description'),
            ]);
        });

        return redirect()->route('admin.categories.index')->with('success', 'Danh mục mới đã được tạo thành công!');
    }

    public function edit($id)
    {
        $category = Category::with('descriptions')->where('category_id', $id)->firstOrFail();

        $moduleTypes = [
            'congtrinhxaydung' => 'Công Trình Xây Dựng (congtrinhxaydung)',
            'news'             => 'Tin Tức & Truyền Thông (news)',
            'duandautu'        => 'Dự Án Đầu Tư (duandautu)',
            'recruitment'      => 'Vị Trí Tuyển Dụng (recruitment)',
        ];

        return view('admin.categories.edit', compact('category', 'moduleTypes'));
    }

    public function update(CategoryUpdateRequest $request, $id)
    {

        $rawSlug = $request->input('slug') ?: $request->input('vi_name');
        $slug = Str::slug($rawSlug);

        // Ensure unique slug excluding current category
        $baseSlug = $slug;
        $counter = 1;
        while (Category::where('slug', $slug)->where('category_id', '!=', $id)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        DB::transaction(function () use ($request, $id, $slug) {
            $cat = Category::where('category_id', $id)->firstOrFail();
            $cat->update([
                'module_type' => $request->input('module_type'),
                'slug'        => $slug,
                'image'       => $request->input('image', $cat->image),
                'sort_order'  => $request->input('sort_order', $cat->sort_order),
                'status'      => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'name'             => $request->input('vi_name'),
                'description'      => $request->input('vi_description'),
                'meta_title'       => $request->input('vi_meta_title'),
                'meta_description' => $request->input('vi_meta_description'),
            ];
            if (CategoryDescription::where('category_id', $id)->where('language_id', 1)->exists()) {
                CategoryDescription::where('category_id', $id)->where('language_id', 1)->update($viData);
            } else {
                CategoryDescription::create(array_merge(['category_id' => $id, 'language_id' => 1], $viData));
            }

            $enData = [
                'name'             => $request->input('en_name') ?: $request->input('vi_name'),
                'description'      => $request->input('en_description'),
                'meta_title'       => $request->input('en_meta_title'),
                'meta_description' => $request->input('en_meta_description'),
            ];
            if (CategoryDescription::where('category_id', $id)->where('language_id', 2)->exists()) {
                CategoryDescription::where('category_id', $id)->where('language_id', 2)->update($enData);
            } else {
                CategoryDescription::create(array_merge(['category_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.categories.index')->with('success', 'Danh mục đã được cập nhật thành công!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Category::where('category_id', $id)->delete();
            CategoryDescription::where('category_id', $id)->delete();
        });

        \App\Support\PublicCache::flushContent();

        return redirect()->back()->with('success', 'Đã xóa danh mục thành công.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            Category::class,
            $request->input('ids'),
            'category_id',
            function (Category $cat) {
                CategoryDescription::where('category_id', $cat->category_id)->delete();
            },
            'danh mục'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.categories.index')->with('success', $result['message']);
    }
}
