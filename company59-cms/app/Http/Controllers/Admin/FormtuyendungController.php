<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Models\Formtuyendung;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FormtuyendungController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $submissions = Formtuyendung::with('recruitment.descriptions')->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.formtuyendung.index', compact('submissions'));
    }

    public function downloadCv($id)
    {
        $submission = Formtuyendung::where('formtuyendung_id', $id)->firstOrFail();
        $cvPath = $submission->cv_file;

        if (!$cvPath || str_contains($cvPath, '..') || str_starts_with($cvPath, '/') || preg_match('/^[a-zA-Z]:/', $cvPath)) {
            return redirect()->back()->with('error', 'Hồ sơ này không đính kèm tệp CV.');
        }

        // Private storage disk is the canonical location.
        if (Storage::disk('local')->exists($cvPath)) {
            \App\Services\AuditLogService::log('cv_download', 'formtuyendung', $id, ['cv_file' => $cvPath]);
            return Storage::disk('local')->download($cvPath, 'CV_' . \Illuminate\Support\Str::slug($submission->fullname) . '.' . pathinfo($cvPath, PATHINFO_EXTENSION));
        }

        // Guarded legacy fallback for pre-migration CVs stored under public/.
        // Only relative paths under uploads/ or cv/ are allowed, with realpath containment.
        if (preg_match('#^(uploads|cv)/[A-Za-z0-9._/\-]+$#', $cvPath)) {
            $candidate = realpath(public_path($cvPath));
            $root = realpath(public_path());
            if ($candidate && $root && str_starts_with($candidate, $root . DIRECTORY_SEPARATOR) && is_file($candidate)) {
                return response()->download($candidate);
            }
        }

        return redirect()->back()->with('error', 'Không tìm thấy tệp CV trên hệ thống máy chủ.');
    }

    public function destroy($id)
    {
        $submission = Formtuyendung::where('formtuyendung_id', $id)->first();
        if ($submission) {
            if ($submission->cv_file && !str_contains($submission->cv_file, '..') && !str_starts_with($submission->cv_file, '/')) {
                if (Storage::disk('local')->exists($submission->cv_file)) {
                    Storage::disk('local')->delete($submission->cv_file);
                }
            }
            $submission->delete();
        }

        return redirect()->back()->with('success', 'Đã xóa hồ sơ ứng tuyển và tệp đính kèm.');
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
            Formtuyendung::class,
            $request->input('ids'),
            'formtuyendung_id',
            function (Formtuyendung $submission) {
                if ($submission->cv_file && !str_contains($submission->cv_file, '..') && !str_starts_with($submission->cv_file, '/')) {
                    if (Storage::disk('local')->exists($submission->cv_file)) {
                        Storage::disk('local')->delete($submission->cv_file);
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
        if (count($cleanIds) > 100) {
            return redirect()->back()->with('error', 'Chỉ được tải tối đa 100 hồ sơ cùng lúc.');
        }
        $submissions = Formtuyendung::whereIn('formtuyendung_id', $cleanIds)->get();

        if ($submissions->isEmpty()) {
            return redirect()->back()->with('error', 'Không tìm thấy hồ sơ nào tương ứng với lựa chọn.');
        }

        if (!class_exists('\ZipArchive')) {
            return redirect()->back()->with('error', 'Máy chủ chưa kích hoạt phần mở rộng ZipArchive để tạo tệp nén.');
        }

        $zipFileName = 'CV_Goi_Ung_Vien_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.zip';
        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }
        // Clean up stale temp archives older than 1 hour.
        foreach (glob($tempDir . '/CV_Goi_Ung_Vien_*.zip') ?: [] as $stale) {
            if (is_file($stale) && (time() - filemtime($stale)) > 3600) {
                @unlink($stale);
            }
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
            if (!str_contains($cvPath, '..') && !str_starts_with($cvPath, '/') && Storage::disk('local')->exists($cvPath)) {
                $absolutePath = Storage::disk('local')->path($cvPath);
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

