<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\InvestmentStoreRequest;
use App\Http\Requests\Admin\InvestmentUpdateRequest;
use App\Models\Duandautu;
use App\Models\DuandautuDescription;
use App\Models\DuandautuImage;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DuandautuController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $investments = Duandautu::with('descriptions')->orderBy('sort_order', 'asc')->get();
        return view('admin.investments.index', compact('investments'));
    }

    public function create()
    {
        return view('admin.investments.form');
    }

    public function store(InvestmentStoreRequest $request)
    {
        DB::transaction(function () use ($request) {
            $inv = Duandautu::create([
                'image'          => $request->input('image'),
                'total_capital'  => $request->input('total_capital'),
                'location'       => $request->input('location'),
                'land_area'      => $request->input('land_area'),
                'project_status' => $request->input('project_status', 'Đang triển khai'),
                'sort_order'     => $request->input('sort_order', 0),
                // B-16: absent status defaults to draft (0); the form always
                // posts the hidden 0 + optional checkbox 1 pair.
                'status'         => (int) $request->input('status', 0) === 1 ? 1 : 0,
            ]);

            DuandautuDescription::create([
                'duandautu_id' => $inv->duandautu_id,
                'language_id'  => 1,
                'name'         => $request->input('vi_name'),
                'intro'        => $request->input('vi_intro'),
                'description'  => $request->input('vi_description'),
            ]);

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            $enIntro = $request->input('en_intro') ?: $request->input('vi_intro');
            $enDesc = $request->input('en_description') ?: $request->input('vi_description');

            DuandautuDescription::create([
                'duandautu_id' => $inv->duandautu_id,
                'language_id'  => 2,
                'name'         => $enName,
                'intro'        => $enIntro,
                'description'  => $enDesc,
            ]);

            if ($request->filled('gallery_images') && is_array($request->input('gallery_images'))) {
                foreach (array_values(array_filter($request->input('gallery_images'))) as $idx => $gImg) {
                    DuandautuImage::create([
                        'duandautu_id'     => $inv->duandautu_id,
                        'image'            => trim($gImg),
                        'caption'          => 'Ảnh dự án ' . ($idx + 1),
                        'image_sort_order' => $idx + 1,
                    ]);
                }
            }
        });

        return redirect()->route('admin.investments.index')->with('success', 'Dự án đầu tư đã được thêm thành công!');
    }

    public function edit($id)
    {
        $investment = Duandautu::with(['descriptions', 'images'])->where('duandautu_id', $id)->firstOrFail();
        return view('admin.investments.edit', compact('investment'));
    }

    public function update(InvestmentUpdateRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $inv = Duandautu::where('duandautu_id', $id)->firstOrFail();
            $inv->update([
                'image'          => $request->input('image', $inv->image),
                'total_capital'  => $request->input('total_capital'),
                'location'       => $request->input('location'),
                'land_area'      => $request->input('land_area'),
                'project_status' => $request->input('project_status', $inv->project_status),
                'sort_order'     => $request->input('sort_order', $inv->sort_order),
                // B-16: a partial update that omits status keeps the stored
                // value; a form unchecking the box posts the hidden 0.
                'status'         => $request->has('status')
                    ? ((int) $request->input('status') === 1 ? 1 : 0)
                    : (int) $inv->status,
            ]);

            $viData = [
                'name'        => $request->input('vi_name'),
                'intro'       => $request->input('vi_intro'),
                'description' => $request->input('vi_description')
            ];
            if (DuandautuDescription::where('duandautu_id', $id)->where('language_id', 1)->exists()) {
                DuandautuDescription::where('duandautu_id', $id)->where('language_id', 1)->update($viData);
            } else {
                DuandautuDescription::create(array_merge(['duandautu_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            $enIntro = $request->input('en_intro') ?: $request->input('vi_intro');
            $enDesc = $request->input('en_description') ?: $request->input('vi_description');

            $enData = [
                'name'        => $enName,
                'intro'       => $enIntro,
                'description' => $enDesc
            ];
            if (DuandautuDescription::where('duandautu_id', $id)->where('language_id', 2)->exists()) {
                DuandautuDescription::where('duandautu_id', $id)->where('language_id', 2)->update($enData);
            } else {
                DuandautuDescription::create(array_merge(['duandautu_id' => $id, 'language_id' => 2], $enData));
            }

            if ($request->has('gallery_images') && is_array($request->input('gallery_images'))) {
                DuandautuImage::where('duandautu_id', $id)->delete();
                foreach (array_values(array_filter($request->input('gallery_images'))) as $idx => $gImg) {
                    DuandautuImage::create([
                        'duandautu_id'     => $id,
                        'image'            => trim($gImg),
                        'caption'          => 'Ảnh dự án ' . ($idx + 1),
                        'image_sort_order' => $idx + 1,
                    ]);
                }
            }
        });

        return redirect()->route('admin.investments.index')->with('success', 'Dự án đầu tư đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Duandautu::where('duandautu_id', $id)->delete();
            DuandautuDescription::where('duandautu_id', $id)->delete();
            DuandautuImage::where('duandautu_id', $id)->delete();
        });
        return redirect()->back()->with('success', 'Đã xóa dự án đầu tư.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            Duandautu::class,
            $request->input('ids'),
            'duandautu_id',
            function (Duandautu $inv) {
                DuandautuDescription::where('duandautu_id', $inv->duandautu_id)->delete();
                DuandautuImage::where('duandautu_id', $inv->duandautu_id)->delete();
            },
            'dự án đầu tư'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.investments.index')->with('success', $result['message']);
    }

    public function bulkStatus(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer',
            'status' => 'required|integer|in:0,1',
        ]);

        $result = $bulkService->executeBulkStatusToggle(
            Duandautu::class,
            $request->input('ids'),
            (int) $request->input('status'),
            'status',
            'duandautu_id',
            'dự án đầu tư'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.investments.index')->with('success', $result['message']);
    }
}
