<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use App\Support\ContentSearch;
use App\Support\Csv;
use App\Traits\AuthorizesDestructiveActions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    use AuthorizesDestructiveActions;

    public function index(Request $request)
    {
        // Audit data (usernames, IPs, metadata) is superadmin-only by default
        // (OD-10). The check runs before any query.
        $this->authorizeAuditRead();

        [$query, $action, $module, $keyword] = $this->filter($request);

        $logs = $query->paginate(25)->withQueryString();

        // Storage & Log metrics
        $totalLogsCount = AuditLog::count();
        $oldestLog = AuditLog::oldest('created_at')->first();
        $estimatedSizeKb = round($totalLogsCount * 0.35, 1);

        $modules = AuditLog::select('module')->distinct()->whereNotNull('module')->pluck('module');
        $actions = AuditLog::select('action')->distinct()->whereNotNull('action')->pluck('action');

        return view('admin.audit_logs.index', compact(
            'logs',
            'action',
            'module',
            'keyword',
            'modules',
            'actions',
            'totalLogsCount',
            'oldestLog',
            'estimatedSizeKb'
        ));
    }

    /**
     * Prune old audit logs based on retention days or prune all.
     */
    public function prune(Request $request)
    {
        // Only superadmins may prune/truncate audit forensics (OD-10 default).
        $this->authorizeAuditPrune();

        $validated = $request->validate([
            'retention' => 'required|string|in:30,60,90,180,all',
        ]);

        $retention = $validated['retention'];
        $currentUser = auth()->user();

        if ($retention === 'all') {
            $deletedCount = AuditLog::count();
            AuditLog::truncate();

            AuditLogService::log('prune_all', 'audit_logs', null, [
                'deleted_count' => $deletedCount,
                'initiated_by'  => $currentUser->username ?? 'admin',
            ]);

            return redirect()->route('admin.audit-logs.index')
                ->with('success', "Đã xóa toàn bộ {$deletedCount} bản ghi nhật ký hệ thống thành công. Dung lượng cơ sở dữ liệu đã được giải phóng.");
        }

        $days = (int) $retention;
        $cutoffDate = Carbon::now()->subDays($days);
        $deletedCount = AuditLog::where('created_at', '<', $cutoffDate)->delete();

        AuditLogService::log('prune', 'audit_logs', null, [
            'deleted_count'  => $deletedCount,
            'retention_days' => $days,
            'cutoff_date'    => $cutoffDate->toDateTimeString(),
            'initiated_by'   => $currentUser->username ?? 'admin',
        ]);

        return redirect()->route('admin.audit-logs.index')
            ->with('success', "Đã dọn dẹp {$deletedCount} bản ghi nhật ký cũ hơn {$days} ngày (trước ngày {$cutoffDate->format('d/m/Y')}) thành công.");
    }

    /**
     * Export audit logs as CSV archive.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAuditExport();

        [$query, $action, $module, $keyword] = $this->filter($request);

        $filename = 'company59_audit_logs_' . date('Ymd_His') . '.csv';

        // B-11: audit-log export is itself an auditable export action. The
        // keyword value is deliberately not recorded (it can contain PII).
        AuditLogService::log('audit_export', 'audit_logs', null, [
            'filters' => [
                'action'      => $action ?: null,
                'module'      => $module ?: null,
                'has_keyword' => $keyword !== null && $keyword !== '',
            ],
        ]);

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // Add UTF-8 BOM for Microsoft Excel compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // CSV Header
            Csv::row($handle, ['ID', 'Thời Gian', 'Tài Khoản', 'Hành Động', 'Module', 'Thực Thể ID', 'Địa Chỉ IP', 'Chi Tiết Dữ Liệu']);

            $query->chunk(200, function ($logs) use ($handle) {
                foreach ($logs as $log) {
                    $detailsStr = is_array($log->details)
                        ? json_encode($log->details, JSON_UNESCAPED_UNICODE)
                        : (string) $log->details;

                    Csv::row($handle, [
                        $log->id,
                        $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '',
                        $log->username,
                        $log->action,
                        $log->module,
                        $log->entity_id ?? '',
                        $log->ip_address,
                        $detailsStr,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Validated filter set shared by the index list and the CSV export.
     *
     * `module` labels come from BulkActionService and may be human-readable
     * Vietnamese names (spaces allowed); `action` values are machine tokens.
     *
     * @return array{0: Builder<AuditLog>, 1: string|null, 2: string|null, 3: string|null}
     */
    private function filter(Request $request): array
    {
        $validated = $request->validate([
            'action' => ['nullable', 'string', 'max:64', 'alpha_dash'],
            'module' => ['nullable', 'string', 'max:64', 'regex:/^[\pL\pM\pN _-]+$/u'],
            'q'      => ['nullable', 'string', 'max:255'],
        ]);

        $action = $validated['action'] ?? null;
        $module = $validated['module'] ?? null;
        $keyword = $validated['q'] ?? null;

        $query = AuditLog::orderBy('created_at', 'desc');

        if ($action !== null && $action !== '') {
            $query->where('action', $action);
        }

        if ($module !== null && $module !== '') {
            $query->where('module', $module);
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $like = ContentSearch::likeTerm($keyword);

            $query->where(function (Builder $q) use ($like) {
                $q->where('username', 'like', $like)
                  ->orWhere('ip_address', 'like', $like)
                  ->orWhere('entity_id', 'like', $like)
                  ->orWhere('action', 'like', $like)
                  ->orWhere('module', 'like', $like);
            });
        }

        return [$query, $action, $module, $keyword];
    }
}
