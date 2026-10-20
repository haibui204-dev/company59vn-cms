<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\ProjectStoreRequest;
use App\Http\Requests\Admin\ProjectUpdateRequest;
use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\CongtrinhxaydungImage;
use App\Models\UrlAliasDescription;
use App\Services\BulkActionService;
use App\Services\ProjectService;
use Illuminate\Http\Request;

class CongtrinhxaydungController extends Controller
{
    use AuthorizesDestructiveActions;
    public function __construct(
        protected ProjectService $projectService
    ) {}

    public function index(Request $request)
    {
        $catId = $request->input('category_id');
        $query = Congtrinhxaydung::with(['descriptions', 'category.descriptions']);

        if ($catId) {
            $query->where('category_id', $catId);
        }

        $projects = $query->orderBy('sort_order', 'asc')->paginate(15);
        $categories = Category::with('descriptions')
            ->where('module_type', 'congtrinhxaydung')
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        return view('admin.projects.index', compact('projects', 'categories', 'catId'));
    }

    public function create()
    {
        $categories = Category::with('descriptions')
            ->where('module_type', 'congtrinhxaydung')
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        if ($categories->isEmpty()) {
            $categories = Category::with('descriptions')->where('status', 1)->get();
        }

        return view('admin.projects.form', compact('categories'));
    }

    public function store(ProjectStoreRequest $request)
    {
        $this->projectService->createProject($request->validated());

        return redirect()->route('admin.projects.index')->with('success', 'Công trình xây dựng đã được tạo thành công!');
    }

    public function edit($id)
    {
        $project = Congtrinhxaydung::with(['descriptions', 'images', 'category.descriptions'])->where('congtrinhxaydung_id', $id)->firstOrFail();
        $categories = Category::with('descriptions')
            ->where('module_type', 'congtrinhxaydung')
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        if ($categories->isEmpty()) {
            $categories = Category::with('descriptions')->where('status', 1)->get();
        }

        return view('admin.projects.edit', compact('project', 'categories'));
    }

    public function update(ProjectUpdateRequest $request, $id)
    {
        $this->projectService->updateProject($id, $request->validated());

        return redirect()->route('admin.projects.index')->with('success', 'Công trình đã được cập nhật!');
    }

    public function destroy($id)
    {
        $this->projectService->deleteProject($id);

        return redirect()->back()->with('success', 'Đã xóa công trình.');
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
            Congtrinhxaydung::class,
            $request->input('ids'),
            'congtrinhxaydung_id',
            function (Congtrinhxaydung $p) {
                CongtrinhxaydungDescription::where('congtrinhxaydung_id', $p->congtrinhxaydung_id)->delete();
                CongtrinhxaydungImage::where('congtrinhxaydung_id', $p->congtrinhxaydung_id)->delete();
                UrlAliasDescription::where('query', 'LIKE', "%congtrinhxaydung_id={$p->congtrinhxaydung_id}%")->delete();
            },
            'công trình xây dựng'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.projects.index')->with('success', $result['message']);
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
            Congtrinhxaydung::class,
            $request->input('ids'),
            (int) $request->input('status'),
            'status',
            'congtrinhxaydung_id',
            'công trình xây dựng'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.projects.index')->with('success', $result['message']);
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
            'ids.required'         => 'Vui lòng chọn ít nhất một công trình.',
            'category_id.required' => 'Vui lòng chọn danh mục đích.',
        ]);

        $result = $bulkService->executeBulkCategoryTransfer(
            Congtrinhxaydung::class,
            $request->input('ids'),
            (int) $request->input('category_id'),
            'congtrinhxaydung_id',
            'category_id',
            'công trình xây dựng'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.projects.index')->with('success', $result['message']);
    }
}

