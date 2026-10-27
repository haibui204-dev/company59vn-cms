<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B-11: composite indexes for status/sort lists, the alias-query prefix scan
 * and the audit-log filters, plus MySQL-only FULLTEXT indexes for content
 * search. SQLite has no FULLTEXT engine; the search service falls back to LIKE
 * there, so the FULLTEXT step is skipped on that driver.
 *
 * OD-13 (schema change) is still pending owner approval. The migration is
 * additive and reversible; no column is changed or dropped.
 */
return new class extends Migration
{
    /**
     * @var array<int, array{table: string, columns: array<int, string>, name: string}>
     */
    private array $compositeIndexes = [
        ['table' => 'congtrinhxaydung', 'columns' => ['status', 'sort_order'], 'name' => 'idx_congtrinhxaydung_status_sort'],
        ['table' => 'congtrinhxaydung', 'columns' => ['category_id', 'status', 'sort_order'], 'name' => 'idx_congtrinhxaydung_category_status_sort'],
        ['table' => 'news', 'columns' => ['status', 'sort_order'], 'name' => 'idx_news_status_sort'],
        ['table' => 'news', 'columns' => ['category_id', 'status', 'sort_order'], 'name' => 'idx_news_category_status_sort'],
        ['table' => 'duandautu', 'columns' => ['status', 'sort_order'], 'name' => 'idx_duandautu_status_sort'],
        ['table' => 'congtythanhvien', 'columns' => ['status', 'sort_order'], 'name' => 'idx_congtythanhvien_status_sort'],
        ['table' => 'equipment', 'columns' => ['status', 'sort_order'], 'name' => 'idx_equipment_status_sort'],
        ['table' => 'recruitment', 'columns' => ['status', 'sort_order'], 'name' => 'idx_recruitment_status_sort'],
        ['table' => 'category', 'columns' => ['module_type', 'status', 'sort_order'], 'name' => 'idx_category_module_status_sort'],
        ['table' => 'contact', 'columns' => ['status', 'created_at'], 'name' => 'idx_contact_status_created'],
        ['table' => 'formtuyendung', 'columns' => ['status', 'created_at'], 'name' => 'idx_formtuyendung_status_created'],
        ['table' => 'url_alias_description', 'columns' => ['query'], 'name' => 'idx_url_alias_description_query'],
        ['table' => 'audit_logs', 'columns' => ['action', 'created_at'], 'name' => 'idx_audit_logs_action_created'],
        ['table' => 'audit_logs', 'columns' => ['module', 'created_at'], 'name' => 'idx_audit_logs_module_created'],
    ];

    /**
     * Column lists must match a MySQL FULLTEXT index exactly for MATCH/AGAINST
     * to be accepted. ContentSearch uses the same lists.
     *
     * @var array<int, array{table: string, columns: array<int, string>, name: string}>
     */
    private array $fullTextIndexes = [
        ['table' => 'congtrinhxaydung_description', 'columns' => ['name', 'intro'], 'name' => 'ft_congtrinhxaydung_description_search'],
        ['table' => 'news_description', 'columns' => ['name', 'intro'], 'name' => 'ft_news_description_search'],
        ['table' => 'duandautu_description', 'columns' => ['name', 'intro'], 'name' => 'ft_duandautu_description_search'],
        ['table' => 'equipment_description', 'columns' => ['name', 'specs'], 'name' => 'ft_equipment_description_search'],
        ['table' => 'recruitment_description', 'columns' => ['title', 'department', 'requirements', 'benefits', 'description'], 'name' => 'ft_recruitment_description_search'],
    ];

    public function up(): void
    {
        foreach ($this->compositeIndexes as $index) {
            if (! Schema::hasTable($index['table']) || $this->hasIndex($index['table'], $index['name'])) {
                continue;
            }

            Schema::table($index['table'], function (Blueprint $table) use ($index) {
                $table->index($index['columns'], $index['name']);
            });
        }

        if (! $this->isMySql()) {
            return;
        }

        foreach ($this->fullTextIndexes as $index) {
            if (! Schema::hasTable($index['table']) || $this->hasIndex($index['table'], $index['name'])) {
                continue;
            }

            $table = $this->quotedTable($index['table']);
            $columns = implode(', ', array_map(fn (string $column) => '`'.$column.'`', $index['columns']));

            DB::statement("ALTER TABLE {$table} ADD FULLTEXT `{$index['name']}` ({$columns})");
        }
    }

    public function down(): void
    {
        if ($this->isMySql()) {
            foreach ($this->fullTextIndexes as $index) {
                if (! Schema::hasTable($index['table']) || ! $this->hasIndex($index['table'], $index['name'])) {
                    continue;
                }

                DB::statement('ALTER TABLE '.$this->quotedTable($index['table'])." DROP INDEX `{$index['name']}`");
            }
        }

        foreach ($this->compositeIndexes as $index) {
            if (! Schema::hasTable($index['table']) || ! $this->hasIndex($index['table'], $index['name'])) {
                continue;
            }

            Schema::table($index['table'], function (Blueprint $table) use ($index) {
                $table->dropIndex($index['name']);
            });
        }
    }

    private function isMySql(): bool
    {
        return DB::connection()->getDriverName() === 'mysql';
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        if ($this->isMySql()) {
            return DB::selectOne(
                'select 1 from information_schema.statistics
                 where table_schema = database() and table_name = ? and index_name = ?
                 limit 1',
                [DB::getTablePrefix().$table, $indexName]
            ) !== null;
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            return DB::selectOne(
                "select 1 from sqlite_master where type = 'index' and name = ? limit 1",
                [$indexName]
            ) !== null;
        }

        return false;
    }

    private function quotedTable(string $table): string
    {
        return '`'.DB::getTablePrefix().$table.'`';
    }
};
