<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stable upstream identity for the corporate homepage sections ingested by
 * c59:ingest-upstream (leadership, subsidiaries, hero slides, videos, history,
 * recruitment and the probe-only equipment/capacity groups).
 *
 * The same idempotency contract as projects/news/investments: re-running the
 * crawl updates the same row instead of inserting duplicates or overwriting a
 * real row by numeric id.
 */
return new class extends Migration
{
    private const TABLES = [
        'leadership' => 'idx_leadership_migration_source_key',
        'congtythanhvien' => 'idx_congtythanhvien_migration_source_key',
        'hero_slide' => 'idx_hero_slide_migration_source_key',
        'video' => 'idx_video_migration_source_key',
        'equipment' => 'idx_equipment_migration_source_key',
        'history_timeline' => 'idx_history_timeline_migration_source_key',
        'capacity_report' => 'idx_capacity_report_migration_source_key',
        'recruitment' => 'idx_recruitment_migration_source_key',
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
