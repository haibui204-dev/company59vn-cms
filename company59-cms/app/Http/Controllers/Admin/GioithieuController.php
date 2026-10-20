<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gioithieu;
use App\Models\GioithieuDescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GioithieuController extends Controller
{
    public function index()
    {
        $gioithieu = Gioithieu::with('descriptions')->first() ?? new Gioithieu();
        return view('admin.gioithieu.index', compact('gioithieu'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'vi_name' => 'required|string',
            'vi_description' => 'required|string',
        ]);

        DB::transaction(function () use ($request) {
            $g = Gioithieu::firstOrCreate(['gioithieu_id' => 1]);
            $g->update([
                'image_chutich' => $request->input('image_chutich'),
                'image_home' => $request->input('image_home'),
                'ishome' => $request->has('ishome') ? 1 : 0,
            ]);

            $viData = ['name' => $request->input('vi_name'), 'description' => $request->input('vi_description')];
            if (GioithieuDescription::where('gioithieu_id', $g->gioithieu_id)->where('language_id', 1)->exists()) {
                GioithieuDescription::where('gioithieu_id', $g->gioithieu_id)->where('language_id', 1)->update($viData);
            } else {
                GioithieuDescription::create(array_merge(['gioithieu_id' => $g->gioithieu_id, 'language_id' => 1], $viData));
            }

            $enData = ['name' => $request->input('en_name', $request->input('vi_name')), 'description' => $request->input('en_description')];
            if (GioithieuDescription::where('gioithieu_id', $g->gioithieu_id)->where('language_id', 2)->exists()) {
                GioithieuDescription::where('gioithieu_id', $g->gioithieu_id)->where('language_id', 2)->update($enData);
            } else {
                GioithieuDescription::create(array_merge(['gioithieu_id' => $g->gioithieu_id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->back()->with('success', 'Thông tin Giới thiệu Công ty đã được cập nhật!');
    }
}
