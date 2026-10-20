<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Copyright;
use App\Models\CopyrightDescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CopyrightController extends Controller
{
    public function index()
    {
        $copyright = Copyright::with('descriptions')->first() ?? new Copyright();
        return view('admin.copyright.index', compact('copyright'));
    }

    public function update(Request $request)
    {
        DB::transaction(function () use ($request) {
            $copyright = Copyright::firstOrCreate(['copyright_id' => 1]);

            $viData = ['name' => $request->input('vi_name', 'Bản quyền'), 'description' => $request->input('vi_description')];
            if (CopyrightDescription::where('copyright_id', $copyright->copyright_id)->where('language_id', 1)->exists()) {
                CopyrightDescription::where('copyright_id', $copyright->copyright_id)->where('language_id', 1)->update($viData);
            } else {
                CopyrightDescription::create(array_merge(['copyright_id' => $copyright->copyright_id, 'language_id' => 1], $viData));
            }

            $enData = ['name' => $request->input('en_name', 'Copyright'), 'description' => $request->input('en_description')];
            if (CopyrightDescription::where('copyright_id', $copyright->copyright_id)->where('language_id', 2)->exists()) {
                CopyrightDescription::where('copyright_id', $copyright->copyright_id)->where('language_id', 2)->update($enData);
            } else {
                CopyrightDescription::create(array_merge(['copyright_id' => $copyright->copyright_id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->back()->with('success', 'Thông tin chân trang (Footer) đã được cập nhật thành công!');
    }
}
