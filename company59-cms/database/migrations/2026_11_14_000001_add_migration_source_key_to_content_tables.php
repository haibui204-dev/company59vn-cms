<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stable upstream identity for the incremental Company 59 content ingest.
 *
 * The legacy OpenCart tables are imported by natural key today (sort_order),
 * which breaks as soon as the upstream order changes. `c59:ingest-upstream`
 * upserts on this column instead, so re-running the crawl updates the same
 * row rather than creating a duplicate.
 */
return new class extends Migration
{
    private const TABLES = [
        'congtrinhxaydung' => 'idx_congtrinhxaydung_migration_source_key',
        'duandautu' => 'idx_duandautu_migration_source_key',
        'news' => 'idx_news_migration_source_key',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table => $index) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'migration_source_key')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($index) {
                $blueprint->string('migration_source_key', 512)->nullable();
                $blueprint->index('migration_source_key', $index);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table => $index) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'migration_source_key')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($index) {
                $blueprint->dropIndex($index);
                $blueprint->dropColumn('migration_source_key');
            });
        }
    }
};
