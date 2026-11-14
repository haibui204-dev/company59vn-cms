<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\LegacyMediaCleanerService;
use App\Services\SlugService;
use App\Support\AdminPermissions;
use Illuminate\Http\Request;

class BatchOperationController extends Controller
{
    public function __construct(
        protected LegacyMediaCleanerService $mediaCleanerService
    ) {}

    /**
     * Batch regenerate SEO slugs.
     */
    public function regenerateSlugs(Request $request)
    {
        if (! AdminPermissions::allows(auth()->user(), 'content.delete')) {
            abort(403);
        }

        // B-08: the canonical slug lives on each content row. Categories keep
        // their own slug column, so they are filled alongside the four types.
        $stats = SlugService::backfill();
        $stats['categories'] = [
            'filled' => SlugService::backfillCategories(),
            'collisions' => 0,
            'alias' => 0,
            'kept' => 0,
        ];

        $total = array_sum(array_column($stats, 'filled'));

        AuditLogService::log('batch_seo_slug_regenerate', 'system', null, [
            'stats' => $stats,
            'total' => $total,
        ]);

        $result = [
            'success' => true,
            'stats' => $stats,
            'total' => $total,
            'message' => "Đã đồng bộ và tạo mới thành công {$total} SEO Slugs trên toàn hệ thống.",
        ];

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    /**
     * Batch clean legacy media URLs.
     */
    public function cleanMediaUrls(Request $request)
    {
        if (! AdminPermissions::allows(auth()->user(), 'content.delete')) {
            abort(403);
        }

        $result = $this->mediaCleanerService->cleanLegacyMediaUrls();

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->back()->with('success', $result['message']);
    }
}
