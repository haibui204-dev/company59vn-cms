<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lang;
use App\Models\LangDescription;
use App\Services\LanguageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LangController extends Controller
{
    public function index(Request $request)
    {
        $module = $request->input('module');
        $query = Lang::with('descriptions');

        if ($module) {
            $query->where('module', $module);
        }

        $langs = $query->orderBy('key', 'asc')->paginate(20);
        $modules = Lang::distinct()->pluck('module');

        return view('admin.lang.index', compact('langs', 'modules', 'module'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'vi_name' => 'required|string',
        ]);

        $viName = $request->input('vi_name');
        $enName = $request->input('en_name', $viName);

        DB::transaction(function () use ($id, $viName, $enName) {
            // Update or insert Vietnamese translation
            $viDesc = LangDescription::where('lang_id', $id)->where('language_id', 1)->first();
            if ($viDesc) {
                LangDescription::where('lang_id', $id)->where('language_id', 1)->update(['name' => $viName]);
            } else {
                LangDescription::create(['lang_id' => $id, 'language_id' => 1, 'name' => $viName]);
            }

            // Update or insert English translation
            $enDesc = LangDescription::where('lang_id', $id)->where('language_id', 2)->first();
            if ($enDesc) {
                LangDescription::where('lang_id', $id)->where('language_id', 2)->update(['name' => $enName]);
            } else {
                LangDescription::create(['lang_id' => $id, 'language_id' => 2, 'name' => $enName]);
            }

            // Flush dictionary cache
            LanguageService::flushDictionaryCache();
        });

        return redirect()->back()->with('success', 'Nhãn giao diện đã được cập nhật thành công!');
    }
}
