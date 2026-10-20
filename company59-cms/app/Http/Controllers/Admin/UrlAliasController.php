<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Models\UrlAliasDescription;
use Illuminate\Http\Request;

class UrlAliasController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index(Request $request)
    {
        $search = $request->input('search');
        $query = UrlAliasDescription::query();

        if ($search) {
            $query->where('link_than_thien', 'like', "%{$search}%")->orWhere('query', 'like', "%{$search}%");
        }

        $aliases = $query->orderBy('url_alias_id', 'desc')->paginate(25);
        return view('admin.url-alias.index', compact('aliases', 'search'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'query' => 'required|string',
            'link_than_thien' => 'required|string|unique:url_alias_description,link_than_thien',
        ]);

        UrlAliasDescription::create([
            'query' => $request->input('query'),
            'link_than_thien' => $request->input('link_than_thien'),
            'language_id' => $request->input('language_id', 1),
        ]);

        return redirect()->back()->with('success', 'Đường dẫn thân thiện (SEO Slug) đã được thêm!');
    }

    public function destroy($id)
    {
        UrlAliasDescription::where('url_alias_id', $id)->delete();
        return redirect()->back()->with('success', 'Đã xóa SEO Slug.');
    }

    public function bulkDelete(Request $request, \App\Services\BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            UrlAliasDescription::class,
            $request->input('ids'),
            'url_alias_id',
            null,
            'đường dẫn SEO Slug'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.url-alias.index')->with('success', $result['message']);
    }
}
