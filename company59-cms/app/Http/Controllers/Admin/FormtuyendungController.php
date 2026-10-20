<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Formtuyendung;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FormtuyendungController extends Controller
{
    public function index()
    {
        $submissions = Formtuyendung::with('recruitment.descriptions')->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.formtuyendung.index', compact('submissions'));
    }

    public function downloadCv($id)
    {
        $submission = Formtuyendung::where('formtuyendung_id', $id)->firstOrFail();
        $cvPath = $submission->cv_file;

        if (!$cvPath) {
            return redirect()->back()->with('error', 'Hồ sơ này không đính kèm tệp CV.');
        }

        // Check private storage disk first
        if (Storage::disk('local')->exists($cvPath)) {
            return Storage::disk('local')->download($cvPath, 'CV_' . \Illuminate\Support\Str::slug($submission->fullname) . '.' . pathinfo($cvPath, PATHINFO_EXTENSION));
        }

        // Fallback check in public path for legacy CVs
        if (file_exists(public_path($cvPath))) {
            return response()->download(public_path($cvPath));
        }

        return redirect()->back()->with('error', 'Không tìm thấy tệp CV trên hệ thống máy chủ.');
    }

    public function destroy($id)
    {
        $submission = Formtuyendung::where('formtuyendung_id', $id)->first();
        if ($submission) {
            if ($submission->cv_file) {
                if (Storage::disk('local')->exists($submission->cv_file)) {
                    Storage::disk('local')->delete($submission->cv_file);
                } elseif (file_exists(public_path($submission->cv_file))) {
                    @unlink(public_path($submission->cv_file));
                }
            }
            $submission->delete();
        }

        return redirect()->back()->with('success', 'Đã xóa hồ sơ ứng tuyển và tệp đính kèm.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            Formtuyendung::class,
            $request->input('ids'),
            'formtuyendung_id',
            function (Formtuyendung $submission) {
                if ($submission->cv_file) {
                    if (Storage::disk('local')->exists($submission->cv_file)) {
                        Storage::disk('local')->delete($submission->cv_file);
                    } elseif (file_exists(public_path($submission->cv_file))) {
                        @unlink(public_path($submission->cv_file));
                    }
                }
            },
            'hồ sơ ứng tuyển'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.formtuyendung.index')->with('success', $result['message']);
    }

    /**
     * Download selected candidate CV files as a bundled .zip archive.
     */
    public function bulkDownloadCvZip(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], [
            'ids.required' => 'Vui lòng chọn ít nhất một hồ sơ để tải CV.',
            'ids.min'      => 'Vui lòng chọn ít nhất một hồ sơ để tải CV.',
        ]);

        $cleanIds = array_values(array_filter(array_map('intval', $request->input('ids')), fn($id) => $id > 0));
        $submissions = Formtuyendung::whereIn('formtuyendung_id', $cleanIds)->get();

        if ($submissions->isEmpty()) {
            return redirect()->back()->with('error', 'Không tìm thấy hồ sơ nào tương ứng với lựa chọn.');
        }

        if (!class_exists('\ZipArchive')) {
            return redirect()->back()->with('error', 'Máy chủ chưa kích hoạt phần mở rộng ZipArchive để tạo tệp nén.');
        }

        $zipFileName = 'CV_Goi_Ung_Vien_' . date('Ymd_His') . '.zip';
        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }
        $zipFilePath = $tempDir . '/' . $zipFileName;

        $zip = new \ZipArchive();
        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return redirect()->back()->with('error', 'Không thể khởi tạo tệp nén zip trên máy chủ.');
        }

        $addedFilesCount = 0;
        foreach ($submissions as $sub) {
            $cvPath = $sub->cv_file;
            if (!$cvPath) continue;

            $absolutePath = null;
            if (Storage::disk('local')->exists($cvPath)) {
                $absolutePath = Storage::disk('local')->path($cvPath);
            } elseif (file_exists(public_path($cvPath))) {
                $absolutePath = public_path($cvPath);
            }

            if ($absolutePath && file_exists($absolutePath) && is_readable($absolutePath)) {
                $ext = pathinfo($absolutePath, PATHINFO_EXTENSION);
                $sanitizedName = \Illuminate\Support\Str::slug($sub->fullname, '_');
                $zipEntryName = "CV_{$sanitizedName}_ID{$sub->formtuyendung_id}.{$ext}";

                $zip->addFile($absolutePath, $zipEntryName);
                $addedFilesCount++;
            }
        }

        $zip->close();

        if ($addedFilesCount === 0 || !file_exists($zipFilePath)) {
            if (file_exists($zipFilePath)) {
                @unlink($zipFilePath);
            }
            return redirect()->back()->with('error', 'Các hồ sơ đã chọn không chứa tệp CV hợp lệ nào trên máy chủ.');
        }

        \App\Services\AuditLogService::log('bulk_cv_zip_download', 'formtuyendung', null, [
            'candidate_ids' => $cleanIds,
            'files_count'   => $addedFilesCount,
        ]);

        return response()->download($zipFilePath, $zipFileName)->deleteFileAfterSend(true);
    }
}

