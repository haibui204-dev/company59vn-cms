<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BulkActionService
{
    /**
     * Reusable bulk deletion handler with transaction safety, file cleanup, and audit logging.
     *
     * @param string $modelClass The Eloquent Model class or database table name
     * @param array $ids Array of record primary keys
     * @param string $primaryKey Primary key column name (e.g. 'id', 'formtuyendung_id')
     * @param callable|null $fileCleanupCallback Optional callback to unlink associated files before delete
     * @param string $moduleName Human-readable domain name for audit logs and messages
     * @return array Result summary [success => bool, deleted => int, message => string]
     */
    public function executeBulkDelete(
        string $modelClass,
        array $ids,
        string $primaryKey = 'id',
        ?callable $fileCleanupCallback = null,
        string $moduleName = 'bản ghi'
    ): array {
        // 1. Sanitize IDs
        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));

        if (empty($cleanIds)) {
            return [
                'success' => false,
                'deleted' => 0,
                'message' => 'Không có bản ghi hợp lệ nào được chọn để xóa.',
            ];
        }

        return DB::transaction(function () use ($modelClass, $cleanIds, $primaryKey, $fileCleanupCallback, $moduleName) {
            $isEloquent = class_exists($modelClass);
            $deletedCount = 0;

            if ($isEloquent) {
                $records = $modelClass::whereIn($primaryKey, $cleanIds)->get();
                foreach ($records as $record) {
                    // Execute file cleanup callback if provided
                    if ($fileCleanupCallback !== null) {
                        try {
                            $fileCleanupCallback($record);
                        } catch (\Throwable $e) {
                            Log::warning("File cleanup warning during bulk delete of {$moduleName}", [
                                'record_id' => $record->{$primaryKey},
                                'error'     => $e->getMessage(),
                            ]);
                        }
                    }

                    $record->delete();
                    $deletedCount++;
                }
            } else {
                $records = DB::table($modelClass)->whereIn($primaryKey, $cleanIds)->get();
                foreach ($records as $record) {
                    if ($fileCleanupCallback !== null) {
                        try {
                            $fileCleanupCallback($record);
                        } catch (\Throwable $e) {
                            Log::warning("File cleanup warning during bulk delete of {$moduleName}", [
                                'record_id' => is_object($record) ? ($record->{$primaryKey} ?? null) : null,
                                'error'     => $e->getMessage(),
                            ]);
                        }
                    }
                }
                $deletedCount = DB::table($modelClass)->whereIn($primaryKey, $cleanIds)->delete();
            }

            Log::info("Admin user bulk-deleted {$deletedCount} {$moduleName}", [
                'user_id'     => auth()->id(),
                'username'    => auth()->user()?->username,
                'module'      => $moduleName,
                'deleted_ids' => $cleanIds,
                'count'       => $deletedCount,
                'ip'          => request()->ip(),
                'request_id'  => request()->header('X-Request-ID'),
            ]);

            \App\Services\AuditLogService::log('bulk_delete', $moduleName, null, [
                'count'       => $deletedCount,
                'deleted_ids' => $cleanIds,
            ]);

            \App\Support\PublicCache::flushAll();

            return [
                'success' => true,
                'deleted' => $deletedCount,
                'message' => "Đã xóa thành công {$deletedCount} {$moduleName}.",
            ];
        });
    }

    /**
     * Reusable bulk status toggle handler with transaction safety and audit logging.
     *
     * @param string $modelClass The Eloquent Model class or database table name
     * @param array $ids Array of record primary keys
     * @param int $status Target status value (e.g. 1 for active/published, 0 for inactive/hidden)
     * @param string $statusColumn Status column name (default 'status')
     * @param string $primaryKey Primary key column name (e.g. 'id', 'news_id')
     * @param string $moduleName Human-readable domain name for audit logs and messages
     * @return array Result summary [success => bool, updated => int, status => int, message => string]
     */
    public function executeBulkStatusToggle(
        string $modelClass,
        array $ids,
        int $status,
        string $statusColumn = 'status',
        string $primaryKey = 'id',
        string $moduleName = 'bản ghi'
    ): array {
        // 1. Sanitize IDs
        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));

        if (empty($cleanIds)) {
            return [
                'success' => false,
                'updated' => 0,
                'status'  => $status,
                'message' => 'Không có bản ghi hợp lệ nào được chọn để cập nhật trạng thái.',
            ];
        }

        return DB::transaction(function () use ($modelClass, $cleanIds, $status, $statusColumn, $primaryKey, $moduleName) {
            $isEloquent = class_exists($modelClass);

            if ($isEloquent) {
                $updatedCount = $modelClass::whereIn($primaryKey, $cleanIds)->update([$statusColumn => $status]);
            } else {
                $updatedCount = DB::table($modelClass)->whereIn($primaryKey, $cleanIds)->update([$statusColumn => $status]);
            }

            $statusText = $status === 1 ? 'hiển thị' : 'ẩn';

            Log::info("Admin user bulk-updated status of {$updatedCount} {$moduleName} to {$statusText}", [
                'user_id'     => auth()->id(),
                'username'    => auth()->user()?->username,
                'module'      => $moduleName,
                'updated_ids' => $cleanIds,
                'status'      => $status,
                'count'       => $updatedCount,
                'ip'          => request()->ip(),
                'request_id'  => request()->header('X-Request-ID'),
            ]);

            \App\Services\AuditLogService::log('bulk_status_toggle', $moduleName, null, [
                'count'       => $updatedCount,
                'updated_ids' => $cleanIds,
                'status'      => $status,
                'status_text' => $statusText,
            ]);

            \App\Support\PublicCache::flushAll();

            return [
                'success' => true,
                'updated' => $updatedCount,
                'status'  => $status,
                'message' => "Đã cập nhật trạng thái {$statusText} cho {$updatedCount} {$moduleName} thành công.",
            ];
        });
    }

    /**
     * Reusable bulk category transfer handler with transaction safety and audit logging.
     *
     * @param string $modelClass The Eloquent Model class
     * @param array $ids Array of record primary keys
     * @param int $categoryId Target category ID
     * @param string $primaryKey Primary key column name (e.g. 'congtrinhxaydung_id', 'news_id')
     * @param string $categoryColumn Category column name (default 'category_id')
     * @param string $moduleName Human-readable domain name for audit logs and messages
     * @return array Result summary [success => bool, updated => int, message => string]
     */
    public function executeBulkCategoryTransfer(
        string $modelClass,
        array $ids,
        int $categoryId,
        string $primaryKey = 'id',
        string $categoryColumn = 'category_id',
        string $moduleName = 'bản ghi'
    ): array {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));

        if (empty($cleanIds)) {
            return [
                'success' => false,
                'updated' => 0,
                'message' => 'Không có bản ghi hợp lệ nào được chọn.',
            ];
        }

        if ($categoryId <= 0) {
            return [
                'success' => false,
                'updated' => 0,
                'message' => 'Danh mục đích không hợp lệ.',
            ];
        }

        return DB::transaction(function () use ($modelClass, $cleanIds, $categoryId, $primaryKey, $categoryColumn, $moduleName) {
            $isEloquent = class_exists($modelClass);

            if ($isEloquent) {
                $updatedCount = $modelClass::whereIn($primaryKey, $cleanIds)->update([$categoryColumn => $categoryId]);
            } else {
                $updatedCount = DB::table($modelClass)->whereIn($primaryKey, $cleanIds)->update([$categoryColumn => $categoryId]);
            }

            Log::info("Admin user transferred {$updatedCount} {$moduleName} to category ID {$categoryId}", [
                'user_id'     => auth()->id(),
                'username'    => auth()->user()?->username,
                'module'      => $moduleName,
                'updated_ids' => $cleanIds,
                'category_id' => $categoryId,
                'count'       => $updatedCount,
                'ip'          => request()->ip(),
            ]);

            \App\Services\AuditLogService::log('bulk_category_transfer', $moduleName, null, [
                'count'       => $updatedCount,
                'updated_ids' => $cleanIds,
                'category_id' => $categoryId,
            ]);

            \App\Support\PublicCache::flushAll();

            return [
                'success' => true,
                'updated' => $updatedCount,
                'message' => "Đã chuyển thành công {$updatedCount} {$moduleName} sang danh mục mới.",
            ];
        });
    }
}

