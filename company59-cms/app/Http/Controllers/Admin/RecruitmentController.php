<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\RecruitmentStoreRequest;
use App\Http\Requests\Admin\RecruitmentUpdateRequest;
use App\Models\Recruitment;
use App\Models\RecruitmentDescription;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecruitmentController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $jobs = Recruitment::with('descriptions')->orderBy('sort_order', 'asc')->get();
        return view('admin.recruitment.index', compact('jobs'));
    }

    public function create()
    {
        return view('admin.recruitment.form');
    }

    public function store(RecruitmentStoreRequest $request)
    {
        DB::transaction(function () use ($request) {
            $job = Recruitment::create([
                'cate'          => $request->input('cate', 0),
                'image_og'      => $request->input('image_og'),
                'deadline'      => $request->input('deadline'),
                'quantity'      => $request->input('quantity', 1),
                'salary_range'  => $request->input('salary_range'),
                'work_location' => $request->input('work_location'),
                'sort_order'    => $request->input('sort_order', 0),
                'status'        => $request->has('status') ? 1 : 0,
            ]);

            RecruitmentDescription::create([
                'recruitment_id' => $job->recruitment_id,
                'language_id'    => 1,
                'title'          => $request->input('vi_title'),
                'department'     => $request->input('vi_department'),
                'requirements'   => $request->input('vi_requirements'),
                'benefits'       => $request->input('vi_benefits'),
                'description'    => $request->input('vi_description'),
            ]);

            $enTitle = $request->input('en_title') ?: $request->input('vi_title');
            $enDept = $request->input('en_department') ?: $request->input('vi_department');

            RecruitmentDescription::create([
                'recruitment_id' => $job->recruitment_id,
                'language_id'    => 2,
                'title'          => $enTitle,
                'department'     => $enDept,
                'requirements'   => $request->input('en_requirements'),
                'benefits'       => $request->input('en_benefits'),
                'description'    => $request->input('en_description'),
            ]);
        });

        return redirect()->route('admin.recruitment.index')->with('success', 'Tin tuyển dụng đã được đăng thành công!');
    }

    public function edit($id)
    {
        $job = Recruitment::with('descriptions')->where('recruitment_id', $id)->firstOrFail();
        return view('admin.recruitment.edit', compact('job'));
    }

    public function update(RecruitmentUpdateRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $job = Recruitment::where('recruitment_id', $id)->firstOrFail();
            $job->update([
                'cate'          => $request->input('cate', 0),
                'image_og'      => $request->input('image_og', $job->image_og),
                'deadline'      => $request->input('deadline'),
                'quantity'      => $request->input('quantity', 1),
                'salary_range'  => $request->input('salary_range'),
                'work_location' => $request->input('work_location'),
                'sort_order'    => $request->input('sort_order', $job->sort_order),
                'status'        => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'title'        => $request->input('vi_title'),
                'department'   => $request->input('vi_department'),
                'requirements' => $request->input('vi_requirements'),
                'benefits'     => $request->input('vi_benefits'),
                'description'  => $request->input('vi_description'),
            ];
            if (RecruitmentDescription::where('recruitment_id', $id)->where('language_id', 1)->exists()) {
                RecruitmentDescription::where('recruitment_id', $id)->where('language_id', 1)->update($viData);
            } else {
                RecruitmentDescription::create(array_merge(['recruitment_id' => $id, 'language_id' => 1], $viData));
            }

            $enTitle = $request->input('en_title') ?: $request->input('vi_title');
            $enDept = $request->input('en_department') ?: $request->input('vi_department');

            $enData = [
                'title'        => $enTitle,
                'department'   => $enDept,
                'requirements' => $request->input('en_requirements'),
                'benefits'     => $request->input('en_benefits'),
                'description'  => $request->input('en_description'),
            ];
            if (RecruitmentDescription::where('recruitment_id', $id)->where('language_id', 2)->exists()) {
                RecruitmentDescription::where('recruitment_id', $id)->where('language_id', 2)->update($enData);
            } else {
                RecruitmentDescription::create(array_merge(['recruitment_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.recruitment.index')->with('success', 'Tin tuyển dụng đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Recruitment::where('recruitment_id', $id)->delete();
            RecruitmentDescription::where('recruitment_id', $id)->delete();
        });
        return redirect()->back()->with('success', 'Đã xóa tin tuyển dụng.');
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
            Recruitment::class,
            $request->input('ids'),
            'recruitment_id',
            function (Recruitment $job) {
                RecruitmentDescription::where('recruitment_id', $job->recruitment_id)->delete();
            },
            'tin tuyển dụng'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.recruitment.index')->with('success', $result['message']);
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
            Recruitment::class,
            $request->input('ids'),
            (int) $request->input('status'),
            'status',
            'recruitment_id',
            'tin tuyển dụng'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.recruitment.index')->with('success', $result['message']);
    }
}
