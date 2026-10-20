<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\SubsidiaryStoreRequest;
use App\Http\Requests\Admin\SubsidiaryUpdateRequest;
use App\Models\Congtythanhvien;
use App\Models\CongtythanhvienDescription;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CongtythanhvienController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $subsidiaries = Congtythanhvien::with('descriptions')->orderBy('sort_order', 'asc')->get();
        return view('admin.subsidiaries.index', compact('subsidiaries'));
    }

    public function create()
    {
        return view('admin.subsidiaries.form');
    }

    public function store(SubsidiaryStoreRequest $request)
    {
        DB::transaction(function () use ($request) {
            $sub = Congtythanhvien::create([
                'logo'             => $request->input('logo'),
                'image'            => $request->input('image'),
                'region'           => $request->input('region', 'mien-bac'),
                'phone'            => $request->input('phone'),
                'email'            => $request->input('email'),
                'website'          => $request->input('website'),
                'address'          => $request->input('address'),
                'established_year' => $request->input('established_year', 2000),
                'sort_order'       => $request->input('sort_order', 0),
                'status'           => $request->has('status') ? 1 : 0,
            ]);

            CongtythanhvienDescription::create([
                'congtythanhvien_id' => $sub->congtythanhvien_id,
                'language_id'        => 1,
                'name'               => $request->input('vi_name'),
                'short_intro'        => $request->input('vi_intro'),
                'description'        => $request->input('vi_description'),
                'key_projects'       => $request->input('vi_key_projects')
            ]);

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            CongtythanhvienDescription::create([
                'congtythanhvien_id' => $sub->congtythanhvien_id,
                'language_id'        => 2,
                'name'               => $enName,
                'short_intro'        => $request->input('en_intro'),
                'description'        => $request->input('en_description'),
                'key_projects'       => $request->input('en_key_projects')
            ]);
        });

        return redirect()->route('admin.subsidiaries.index')->with('success', 'Đơn vị thành viên đã được thêm thành công!');
    }

    public function edit($id)
    {
        $subsidiary = Congtythanhvien::with('descriptions')->where('congtythanhvien_id', $id)->firstOrFail();
        $sub = $subsidiary;
        return view('admin.subsidiaries.edit', compact('subsidiary', 'sub'));
    }

    public function update(SubsidiaryUpdateRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $sub = Congtythanhvien::where('congtythanhvien_id', $id)->firstOrFail();
            $sub->update([
                'logo'             => $request->input('logo', $sub->logo),
                'image'            => $request->input('image', $sub->image),
                'region'           => $request->input('region', $sub->region),
                'phone'            => $request->input('phone'),
                'email'            => $request->input('email'),
                'website'          => $request->input('website'),
                'address'          => $request->input('address'),
                'established_year' => $request->input('established_year', $sub->established_year),
                'sort_order'       => $request->input('sort_order', $sub->sort_order),
                'status'           => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'name'         => $request->input('vi_name'),
                'short_intro'  => $request->input('vi_intro'),
                'description'  => $request->input('vi_description'),
                'key_projects' => $request->input('vi_key_projects')
            ];
            if (CongtythanhvienDescription::where('congtythanhvien_id', $id)->where('language_id', 1)->exists()) {
                CongtythanhvienDescription::where('congtythanhvien_id', $id)->where('language_id', 1)->update($viData);
            } else {
                CongtythanhvienDescription::create(array_merge(['congtythanhvien_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            $enData = [
                'name'         => $enName,
                'short_intro'  => $request->input('en_intro'),
                'description'  => $request->input('en_description'),
                'key_projects' => $request->input('en_key_projects')
            ];
            if (CongtythanhvienDescription::where('congtythanhvien_id', $id)->where('language_id', 2)->exists()) {
                CongtythanhvienDescription::where('congtythanhvien_id', $id)->where('language_id', 2)->update($enData);
            } else {
                CongtythanhvienDescription::create(array_merge(['congtythanhvien_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.subsidiaries.index')->with('success', 'Đơn vị thành viên đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Congtythanhvien::where('congtythanhvien_id', $id)->delete();
            CongtythanhvienDescription::where('congtythanhvien_id', $id)->delete();
        });
        return redirect()->back()->with('success', 'Đã xóa đơn vị thành viên.');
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
            Congtythanhvien::class,
            $request->input('ids'),
            'congtythanhvien_id',
            function (Congtythanhvien $sub) {
                CongtythanhvienDescription::where('congtythanhvien_id', $sub->congtythanhvien_id)->delete();
            },
            'đơn vị thành viên'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.subsidiaries.index')->with('success', $result['message']);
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
            Congtythanhvien::class,
            $request->input('ids'),
            (int) $request->input('status'),
            'status',
            'congtythanhvien_id',
            'đơn vị thành viên'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.subsidiaries.index')->with('success', $result['message']);
    }
}
