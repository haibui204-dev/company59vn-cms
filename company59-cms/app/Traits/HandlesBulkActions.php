<?php

namespace App\Traits;

use App\Services\BulkActionService;
use Illuminate\Http\Request;

trait HandlesBulkActions
{
    /**
     * Handle bulk deletion request.
     */
    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        if (method_exists($this, 'authorizeDestructive')) {
            $this->authorizeDestructive();
        }

        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], [
            'ids.required' => 'Vui lòng chọn ít nhất một bản ghi để xóa.',
            'ids.min'      => 'Vui lòng chọn ít nhất một bản ghi để xóa.',
        ]);

        $modelClass = property_exists($this, 'bulkModel') ? $this->bulkModel : null;
        $primaryKey = property_exists($this, 'bulkPrimaryKey') ? $this->bulkPrimaryKey : 'id';
        $moduleName = property_exists($this, 'bulkModuleName') ? $this->bulkModuleName : 'bản ghi';
        $cleanupCallback = null;
        if (method_exists($this, 'bulkCleanup')) {
            $cleanupCallback = [$this, 'bulkCleanup'];
        } elseif (property_exists($this, 'bulkCleanupCallback')) {
            $cleanupCallback = $this->bulkCleanupCallback;
        }

        if (!$modelClass) {
            throw new \RuntimeException('Property $bulkModel is not defined in ' . static::class);
        }

        $result = $bulkService->executeBulkDelete(
            $modelClass,
            $request->input('ids'),
            $primaryKey,
            $cleanupCallback,
            $moduleName
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    /**
     * Handle bulk status toggle request.
     */
    public function bulkStatus(Request $request, BulkActionService $bulkService)
    {
        if (method_exists($this, 'authorizeDestructive')) {
            $this->authorizeDestructive();
        }

        $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer',
            'status' => 'required|integer|in:0,1',
        ], [
            'ids.required'    => 'Vui lòng chọn ít nhất một bản ghi để cập nhật trạng thái.',
            'status.required' => 'Trạng thái cập nhật không hợp lệ.',
            'status.in'       => 'Trạng thái chỉ có thể là 0 (ẩn) hoặc 1 (hiển thị).',
        ]);

        $modelClass = property_exists($this, 'bulkModel') ? $this->bulkModel : null;
        $primaryKey = property_exists($this, 'bulkPrimaryKey') ? $this->bulkPrimaryKey : 'id';
        $statusColumn = property_exists($this, 'bulkStatusColumn') ? $this->bulkStatusColumn : 'status';
        $moduleName = property_exists($this, 'bulkModuleName') ? $this->bulkModuleName : 'bản ghi';

        if (!$modelClass) {
            throw new \RuntimeException('Property $bulkModel is not defined in ' . static::class);
        }

        $result = $bulkService->executeBulkStatusToggle(
            $modelClass,
            $request->input('ids'),
            (int) $request->input('status'),
            $statusColumn,
            $primaryKey,
            $moduleName
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->back()->with('success', $result['message']);
    }
}
