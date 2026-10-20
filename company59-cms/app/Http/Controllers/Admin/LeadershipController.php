<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\LeadershipStoreRequest;
use App\Http\Requests\Admin\LeadershipUpdateRequest;
use App\Models\Leadership;
use App\Models\LeadershipDescription;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeadershipController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $leaders = Leadership::with('descriptions')->orderBy('sort_order', 'asc')->get();
        return view('admin.leadership.index', compact('leaders'));
    }

    public function create()
    {
        return view('admin.leadership.form');
    }

    public function store(LeadershipStoreRequest $request)
    {
        DB::transaction(function () use ($request) {
            $l = Leadership::create([
                'avatar'           => $request->input('avatar'),
                'military_rank'    => $request->input('military_rank'),
                'leadership_group' => $request->input('leadership_group', 'board'),
                'projects_count'   => $request->input('projects_count', 0),
                'experience_years' => $request->input('experience_years', 0),
                'awards_count'     => $request->input('awards_count', 0),
                'sort_order'       => $request->input('sort_order', 0),
                'status'           => $request->has('status') ? 1 : 0,
            ]);

            LeadershipDescription::create([
                'leadership_id' => $l->leadership_id,
                'language_id'   => 1,
                'name'          => $request->input('vi_name'),
                'role'          => $request->input('vi_role'),
                'bio'           => $request->input('vi_bio'),
            ]);

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            $enRole = $request->input('en_role') ?: $request->input('vi_role');
            $enBio = $request->input('en_bio') ?: $request->input('vi_bio');

            LeadershipDescription::create([
                'leadership_id' => $l->leadership_id,
                'language_id'   => 2,
                'name'          => $enName,
                'role'          => $enRole,
                'bio'           => $enBio,
            ]);
        });

        return redirect()->route('admin.leadership.index')->with('success', 'Thông tin thành viên Ban Lãnh Đạo đã được thêm!');
    }

    public function edit($id)
    {
        $leader = Leadership::with('descriptions')->where('leadership_id', $id)->firstOrFail();
        return view('admin.leadership.edit', compact('leader'));
    }

    public function update(LeadershipUpdateRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $l = Leadership::where('leadership_id', $id)->firstOrFail();
            $l->update([
                'avatar'           => $request->input('avatar', $l->avatar),
                'military_rank'    => $request->input('military_rank'),
                'leadership_group' => $request->input('leadership_group', $l->leadership_group ?? 'board'),
                'projects_count'   => $request->input('projects_count', $l->projects_count),
                'experience_years' => $request->input('experience_years', $l->experience_years),
                'awards_count'     => $request->input('awards_count', $l->awards_count),
                'sort_order'       => $request->input('sort_order', $l->sort_order),
                'status'           => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'name' => $request->input('vi_name'),
                'role' => $request->input('vi_role'),
                'bio'  => $request->input('vi_bio'),
            ];
            if (LeadershipDescription::where('leadership_id', $id)->where('language_id', 1)->exists()) {
                LeadershipDescription::where('leadership_id', $id)->where('language_id', 1)->update($viData);
            } else {
                LeadershipDescription::create(array_merge(['leadership_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            $enRole = $request->input('en_role') ?: $request->input('vi_role');
            $enBio = $request->input('en_bio') ?: $request->input('vi_bio');

            $enData = [
                'name' => $enName,
                'role' => $enRole,
                'bio'  => $enBio,
            ];
            if (LeadershipDescription::where('leadership_id', $id)->where('language_id', 2)->exists()) {
                LeadershipDescription::where('leadership_id', $id)->where('language_id', 2)->update($enData);
            } else {
                LeadershipDescription::create(array_merge(['leadership_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.leadership.index')->with('success', 'Thông tin lãnh đạo đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Leadership::where('leadership_id', $id)->delete();
            LeadershipDescription::where('leadership_id', $id)->delete();
        });
        return redirect()->back()->with('success', 'Đã xóa lãnh đạo.');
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
            Leadership::class,
            $request->input('ids'),
            'leadership_id',
            function (Leadership $l) {
                LeadershipDescription::where('leadership_id', $l->leadership_id)->delete();
            },
            'lãnh đạo'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.leadership.index')->with('success', $result['message']);
    }
}
