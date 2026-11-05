<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RedirectController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index(Request $request)
    {
        $this->authorizeSeoView();

        $query = DB::table('redirects')->orderBy('hit_count', 'desc')->orderBy('created_at', 'desc');

        if ($request->filled('q')) {
            $q = $request->input('q');
            $q = is_string($q) ? trim($q) : '';
            $search = '%' . $q . '%';
            $query->where(function ($w) use ($search) {
                $w->where('source_path', 'like', $search)
                  ->orWhere('target_path', 'like', $search);
            });
        }

        $redirects = $query->paginate(20);

        return view('admin.redirects.index', compact('redirects'));
    }

    public function store(Request $request)
    {
        // SEO/settings surface: editor denied by default (OD-10).
        $this->authorizeSeoWrite();

        $validated = $request->validate([
            'source_path' => 'required|string|max:255|unique:redirects,source_path',
            'target_path' => 'required|string|max:255',
            'status_code' => 'required|integer|in:301,302,307,308',
        ]);

        $source = '/' . ltrim(trim($validated['source_path']), '/');
        $target = '/' . ltrim(trim($validated['target_path']), '/');

        DB::table('redirects')->insert([
            'source_path' => $source,
            'target_path' => $target,
            'status_code' => (int) $validated['status_code'],
            'hit_count'   => 0,
            'is_active'   => true,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        Log::info('SEO 301 Redirect rule created', [
            'source'  => $source,
            'target'  => $target,
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('admin.redirects.index')->with('success', 'Thêm quy tắc chuyển hướng 301 thành công!');
    }

    public function destroy(int $id)
    {
        $this->authorizeDestructive();

        DB::table('redirects')->where('id', $id)->delete();

        Log::info('SEO 301 Redirect rule deleted', [
            'redirect_id' => $id,
            'user_id'     => auth()->id(),
        ]);

        return redirect()->route('admin.redirects.index')->with('success', 'Đã xóa quy tắc chuyển hướng!');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            'redirects',
            $request->input('ids'),
            'id',
            null,
            'quy tắc chuyển hướng SEO'
        );

        if ($request->wantsJson()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        return redirect()->route('admin.redirects.index')->with(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );
    }
}
