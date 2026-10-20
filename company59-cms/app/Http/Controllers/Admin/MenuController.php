<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuDescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('descriptions')->where('parent_id', 0)->orderBy('sort_order', 'asc')->get();
        return view('admin.menu.index', compact('menus'));
    }

    public function create()
    {
        $parents = Menu::where('parent_id', 0)->get();
        return view('admin.menu.form', compact('parents'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'link' => 'nullable|string',
            'vi_name' => 'required|string',
        ]);

        DB::transaction(function () use ($request) {
            $menu = Menu::create([
                'parent_id' => $request->input('parent_id', 0),
                'type' => $request->input('type', 'link'),
                'link' => $request->input('link'),
                'icon_class' => $request->input('icon_class'),
                'sort_order' => $request->input('sort_order', 0),
                'status' => $request->has('status') ? 1 : 0,
            ]);

            MenuDescription::create(['menu_id' => $menu->menu_id, 'language_id' => 1, 'name' => $request->input('vi_name')]);
            MenuDescription::create(['menu_id' => $menu->menu_id, 'language_id' => 2, 'name' => $request->input('en_name', $request->input('vi_name'))]);
        });

        \Illuminate\Support\Facades\Cache::forget('navigation_tree_vi');
        \Illuminate\Support\Facades\Cache::forget('navigation_tree_en');

        return redirect()->route('admin.menu.index')->with('success', 'Menu đã được thêm thành công!');
    }

    public function edit($id)
    {
        $menu = Menu::with('descriptions')->where('menu_id', $id)->firstOrFail();
        $parents = Menu::where('parent_id', 0)->where('menu_id', '!=', $id)->get();
        return view('admin.menu.edit', compact('menu', 'parents'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'link' => 'nullable|string',
            'vi_name' => 'required|string',
        ]);

        $menu = Menu::where('menu_id', $id)->firstOrFail();

        DB::transaction(function () use ($request, $menu, $id) {
            $menu->update([
                'parent_id' => $request->input('parent_id', 0),
                'type' => $request->input('type', 'link'),
                'link' => $request->input('link'),
                'icon_class' => $request->input('icon_class'),
                'sort_order' => $request->input('sort_order', 0),
                'status' => $request->has('status') ? 1 : 0,
            ]);

            MenuDescription::where('menu_id', $id)->where('language_id', 1)->update(['name' => $request->input('vi_name')]);
            MenuDescription::where('menu_id', $id)->where('language_id', 2)->update(['name' => $request->input('en_name', $request->input('vi_name'))]);
        });

        \Illuminate\Support\Facades\Cache::forget('navigation_tree_vi');
        \Illuminate\Support\Facades\Cache::forget('navigation_tree_en');

        return redirect()->route('admin.menu.index')->with('success', 'Menu đã được cập nhật thành công!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $childIds = Menu::where('parent_id', $id)->pluck('menu_id')->toArray();
            if (!empty($childIds)) {
                Menu::whereIn('menu_id', $childIds)->delete();
                MenuDescription::whereIn('menu_id', $childIds)->delete();
            }
            Menu::where('menu_id', $id)->delete();
            MenuDescription::where('menu_id', $id)->delete();
        });

        \Illuminate\Support\Facades\Cache::forget('navigation_tree_vi');
        \Illuminate\Support\Facades\Cache::forget('navigation_tree_en');

        return redirect()->back()->with('success', 'Đã xóa menu.');
    }
}
