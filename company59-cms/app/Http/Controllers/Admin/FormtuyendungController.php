<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Models\Formtuyendung;
use App\Services\AuditLogService;
use App\Services\BulkActionService;
use App\Services\PathContainment;
use App\Support\PublicFormWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FormtuyendungController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        // PII gate must run before the query so no candidate data is loaded
        // for an editor (route middleware also denies this route).
        $this->authorizePiiAccess();

        // B-11: candidate list access is an auditable PII event. No candidate
        // field is written to the audit row.
        AuditLogService::log('pii_view', 'formtuyendung', null, ['scope' => 'index']);

        $submissions = Formtuyendung::with('recruitment.descriptions')->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.formtuyendung.index', compact('submissions'));
    }

    public function downloadCv($id)
    {
        $this->authorizePiiAccess();

        $submission = Formtuyendung::where('formtuyendung_id', $id)->firstOrFail();
        $cvPath = $submission->cv_file;

        if (!$cvPath || !PathContainment::isSafeRelative($cvPath)) {
            return redirect()->back()->with('error', 'Hồ sơ này không đính kèm tệp CV.');
        }

        // Private storage disk is the canonical location.
        $privatePath = PathContainment::storagePath('local', $cvPath, ['private/cv', 'cv']);
        if ($privatePath && is_file($privatePath)) {
            \App\Services\AuditLogService::log('cv_download', 'formtuyendung', $id, ['cv_file' => $cvPath]);
            return Storage::disk('local')->download($cvPath, 'CV_' . \Illuminate\Support\Str::slug($submission->fullname) . '.' . pathinfo($cvPath, PATHINFO_EXTENSION));
        }

        // Guarded legacy fallback for pre-migration CVs stored under public/.
        // Only relative paths under uploads/ or cv/ are allowed, with realpath containment.
        $legacyPath = PathContainment::publicPath($cvPath, ['uploads', 'cv']);
        if ($legacyPath && is_file($legacyPath)) {
            \App\Services\AuditLogService::log('cv_download', 'formtuyendung', $id, ['cv_file' => $cvPath]);
            return response()->download($legacyPath);
        }

        return redirect()->back()->with('error', 'Không tìm thấy tệp CV trên hệ thống máy chủ.');
    }

    public function destroy($id)
    {
        $this->authorizePiiAccess();
        $this->authorizeDestructive();

        $submission = Formtuyendung::where('formtuyendung_id', $id)->first();
        $hadCv = false;
        if ($submission) {
            if ($submission->cv_file) {
                $privatePath = PathContainment::storagePath('local', $submission->cv_file, ['private/cv', 'cv']);
                if ($privatePath && is_file($privatePath)) {
                    $hadCv = true;
                    Storage::disk('local')->delete($submission->cv_file);
                }
            }
            $submission->delete();
        }

        AuditLogService::log('delete', 'formtuyendung', (string) $id, [
            'found' => $submission !== null,
            'cv_file_deleted' => $hadCv,
        ]);

        return redirect()->back()->with('success', 'Đã xóa hồ sơ ứng tuyển và tệp đính kèm.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizePiiAccess();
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
                if ($submission->cv_file) {
                    $privatePath = PathContainment::storagePath('local', $submission->cv_file, ['private/cv', 'cv']);
                    if ($privatePath && is_file($privatePath)) {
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
     * B-14: candidate review workflow (new → reviewing → interviewed →
     * rejected, with rejected → reviewing as the explicit reopen path).
     *
     * Route middleware enforces the B-05 `content.update` ability; the PII
     * gate runs before the row is loaded. The note stays in the PII row; the
     * audit event records only the transition and note presence.
     */
    public function updateWorkflow(Request $request, $id)
    {
        $this->authorizePiiAccess();

        $validated = $request->validate([
            'status' => ['required', 'integer', Rule::in(array_keys(PublicFormWorkflow::candidateStatuses()))],
            'note'   => 'nullable|string|max:1000',
        ]);

        $submission = Formtuyendung::where('formtuyendung_id', $id)->firstOrFail();
        $from = (int) $submission->status;
        $to = (int) $validated['status'];

        if (! PublicFormWorkflow::canTransitionCandidate($from, $to)) {
            return back()->withErrors([
                'status' => 'Không thể chuyển từ "' . $submission->statusLabel() . '" sang "'
                    . PublicFormWorkflow::candidateLabel($to) . '".',
            ]);
        }

        $note = trim((string) ($validated['note'] ?? ''));

        $submission->forceFill([
            'status'            => $to,
            'admin_note'        => $note !== '' ? $note : null,
            'status_changed_at' => now(),
            'status_changed_by' => auth()->id(),
        ])->save();

        AuditLogService::log('workflow_status', 'formtuyendung', (string) $submission->formtuyendung_id, [
            'from'         => $from,
            'to'           => $to,
            'note_present' => $note !== '',
            'note_length'  => mb_strlen($note),
        ]);

        return back()->with('success', 'Đã cập nhật trạng thái hồ sơ ứng tuyển.');
    }

    /**
     * Download selected candidate CV files as a bundled .zip archive.
     */
    public function bulkDownloadCvZip(Request $request)
    {
        $this->authorizePiiExport();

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

            $absolutePath = PathContainment::storagePath('local', $cvPath, ['private/cv', 'cv']);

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

