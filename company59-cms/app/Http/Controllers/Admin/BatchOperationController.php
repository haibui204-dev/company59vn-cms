<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LegacyMediaCleanerService;
use App\Services\SeoSlugService;
use App\Support\AdminPermissions;
use Illuminate\Http\Request;

class BatchOperationController extends Controller
{
    public function __construct(
        protected SeoSlugService $seoSlugService,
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

        $result = $this->seoSlugService->regenerateAllSlugs();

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
