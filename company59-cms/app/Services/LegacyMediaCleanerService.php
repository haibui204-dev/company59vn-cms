<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class LegacyMediaCleanerService
{
    /**
     * Scan and localize legacy media URLs across all editorial tables.
     */
    public function cleanLegacyMediaUrls(): array
    {
        $updatedRows = 0;
        $patterns = [
            'https://company59.vn/pictures/' => '/uploads/migration_company59/pictures/',
            'http://company59.vn/pictures/'  => '/uploads/migration_company59/pictures/',
            'https://www.company59.vn/pictures/' => '/uploads/migration_company59/pictures/',
            'http://www.company59.vn/pictures/'  => '/uploads/migration_company59/pictures/',
            '../pictures/' => '/uploads/migration_company59/pictures/',
        ];

        // 1. News descriptions
        $updatedRows += $this->replacePatternsInTable('news_description', ['description'], $patterns);

        // 2. Projects descriptions
        $updatedRows += $this->replacePatternsInTable('congtrinhxaydung_description', ['description', 'intro'], $patterns);

        // 3. Investments descriptions
        $updatedRows += $this->replacePatternsInTable('duandautu_description', ['description', 'intro'], $patterns);

        // 4. About descriptions
        $updatedRows += $this->replacePatternsInTable('gioithieu_description', ['description'], $patterns);

        // 5. Subsidiaries descriptions
        $updatedRows += $this->replacePatternsInTable('congtythanhvien_description', ['description'], $patterns);


        AuditLogService::log('batch_media_url_clean', 'system', null, [
            'updated_records_count' => $updatedRows,
        ]);

        return [
            'success' => true,
            'updated' => $updatedRows,
            'message' => "Đã quét và chuẩn hóa đường dẫn media nội bộ cho {$updatedRows} bản ghi bài viết/dự án thành công.",
        ];
    }

    protected function replacePatternsInTable(string $table, array $columns, array $patterns): int
    {
        $count = 0;
        $records = DB::table($table)->get();

        foreach ($records as $record) {
            $needsUpdate = false;
            $updateData = [];

            foreach ($columns as $column) {
                $content = $record->{$column} ?? null;
                if (!$content) continue;

                $original = $content;
                foreach ($patterns as $search => $replace) {
                    if (str_contains($content, $search)) {
                        $content = str_replace($search, $replace, $content);
                    }
                }

                if ($content !== $original) {
                    $needsUpdate = true;
                    $updateData[$column] = $content;
                }
            }

            if ($needsUpdate && !empty($updateData)) {
                // Determine primary key / composite key
                $query = DB::table($table);
                if (isset($record->id)) {
                    $query->where('id', $record->id);
                } else {
                    foreach ((array)$record as $key => $val) {
                        if (str_ends_with($key, '_id') || $key === 'language_id') {
                            $query->where($key, $val);
                        }
                    }
                }
                $query->update($updateData);
                $count++;
            }
        }

        return $count;
    }
}
