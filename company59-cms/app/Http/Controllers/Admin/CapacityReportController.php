<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Models\CapacityReport;
use App\Models\CapacityReportDescription;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CapacityReportController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $reports = CapacityReport::with('descriptions')->orderBy('sort_order', 'asc')->get();
        return view('admin.capacity-reports.index', compact('reports'));
    }

    public function create()
    {
        return view('admin.capacity-reports.form');
    }

    public function store(Request $request)
    {
        $request->validate([
            'file_pdf' => 'required|string',
            'vi_title' => 'required|string|max:255',
            'en_title' => 'required|string|max:255',
        ], [
            'file_pdf.required' => 'Vui lòng tải lên tài liệu PDF báo cáo năng lực.',
            'vi_title.required' => 'Vui lòng nhập tên tài liệu (Tiếng Việt).',
            'en_title.required' => 'Vui lòng nhập tên tài liệu tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ]);

        DB::transaction(function () use ($request) {
            $r = CapacityReport::create([
                'file_pdf'     => $request->input('file_pdf'),
                'file_size'    => $request->input('file_size', '15 MB'),
                'file_version' => $request->input('file_version', 'v2026.1'),
                'sort_order'   => $request->input('sort_order', 0),
                'status'       => $request->has('status') ? 1 : 0,
            ]);

            CapacityReportDescription::create([
                'report_id'   => $r->report_id,
                'language_id' => 1,
                'title'       => $request->input('vi_title'),
                'description' => $request->input('vi_description')
            ]);

            $enTitle = $request->input('en_title') ?: $request->input('vi_title');
            CapacityReportDescription::create([
                'report_id'   => $r->report_id,
                'language_id' => 2,
                'title'       => $enTitle,
                'description' => $request->input('en_description')
            ]);
        });

        return redirect()->route('admin.capacity-reports.index')->with('success', 'Hồ sơ báo cáo năng lực PDF đã được thêm!');
    }

    public function edit($id)
    {
        $report = CapacityReport::with('descriptions')->where('report_id', $id)->firstOrFail();
        return view('admin.capacity-reports.edit', compact('report'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'vi_title' => 'required|string|max:255',
            'en_title' => 'required|string|max:255',
        ], [
            'vi_title.required' => 'Vui lòng nhập tên tài liệu (Tiếng Việt).',
            'en_title.required' => 'Vui lòng nhập tên tài liệu tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ]);

        DB::transaction(function () use ($request, $id) {
            $r = CapacityReport::where('report_id', $id)->firstOrFail();
            $r->update([
                'file_pdf'     => $request->input('file_pdf', $r->file_pdf),
                'file_size'    => $request->input('file_size', $r->file_size),
                'file_version' => $request->input('file_version', $r->file_version),
                'sort_order'   => $request->input('sort_order', $r->sort_order),
                'status'       => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'title'       => $request->input('vi_title'),
                'description' => $request->input('vi_description')
            ];
            if (CapacityReportDescription::where('report_id', $id)->where('language_id', 1)->exists()) {
                CapacityReportDescription::where('report_id', $id)->where('language_id', 1)->update($viData);
            } else {
                CapacityReportDescription::create(array_merge(['report_id' => $id, 'language_id' => 1], $viData));
            }

            $enTitle = $request->input('en_title') ?: $request->input('vi_title');
            $enData = [
                'title'       => $enTitle,
                'description' => $request->input('en_description')
            ];
            if (CapacityReportDescription::where('report_id', $id)->where('language_id', 2)->exists()) {
                CapacityReportDescription::where('report_id', $id)->where('language_id', 2)->update($enData);
            } else {
                CapacityReportDescription::create(array_merge(['report_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.capacity-reports.index')->with('success', 'Báo cáo năng lực đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            CapacityReport::where('report_id', $id)->delete();
            CapacityReportDescription::where('report_id', $id)->delete();
        });
        return redirect()->back()->with('success', 'Đã xóa báo cáo năng lực.');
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
            CapacityReport::class,
            $request->input('ids'),
            'report_id',
            function (CapacityReport $r) {
                CapacityReportDescription::where('report_id', $r->report_id)->delete();
            },
            'báo cáo năng lực'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.capacity-reports.index')->with('success', $result['message']);
    }
}
