<?php

use App\Services\SlugService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-08: indexed canonical slugs for the four public detail entities.
 *
 * PROPOSED schema change — OD-13 is still pending owner approval. Nothing in
 * this migration has been applied to an owner or production database.
 *
 * Design:
 *  - one nullable `slug` column per content table (191 chars, the index-safe
 *    length used by the rest of this schema), with a unique index;
 *  - the slug lives on the entity, not on the per-language description, so a
 *    detail page has exactly one canonical URL regardless of `?lang`;
 *  - the backfill uses the existing title slug, then a legacy url_alias, then
 *    a deterministic numeric suffix. It is idempotent and keeps existing
 *    values, so a re-run never rewrites a live canonical URL;
 *  - `redirects.target_path` gains an index for the legacy redirect reverse
 *    lookup used to normalise old redirect targets.
 */
return new class extends Migration
{
    private const SLUG_TABLES = [
        'congtrinhxaydung' => 'uk_congtrinhxaydung_slug',
        'news' => 'uk_news_slug',
        'duandautu' => 'uk_duandautu_slug',
        'congtythanhvien' => 'uk_congtythanhvien_slug',
    ];

    public function up(): void
    {
        foreach (self::SLUG_TABLES as $table => $index) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (! Schema::hasColumn($table, 'slug')) {
                Schema::table($table, function (Blueprint $blueprint) use ($index) {
                    $blueprint->string('slug', SlugService::MAX_SLUG_LENGTH)->nullable();
                    $blueprint->unique('slug', $index);
                });
            }
        }

        if (Schema::hasTable('redirects') && ! $this->hasIndex('redirects', 'idx_redirects_target_path')) {
            Schema::table('redirects', function (Blueprint $blueprint) {
                $blueprint->index('target_path', 'idx_redirects_target_path');
            });
        }

        // Backfill only after every unique index exists, so a duplicate title
        // cannot abort the migration halfway through.
        SlugService::backfill();
    }

    public function down(): void
    {
        if (Schema::hasTable('redirects') && $this->hasIndex('redirects', 'idx_redirects_target_path')) {
            Schema::table('redirects', function (Blueprint $blueprint) {
                $blueprint->dropIndex('idx_redirects_target_path');
            });
        }

        foreach (self::SLUG_TABLES as $table => $index) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'slug')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($index) {
                $blueprint->dropUnique($index);
                $blueprint->dropColumn('slug');
            });
        }
    }

    /**
     * Portable index lookup without doctrine/dbal (not installed here).
     * Laravel 10 does not ship Schema::hasIndex().
     */
    private function hasIndex(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $prefixed = $connection->getTablePrefix().$table;

        try {
            if ($connection->getDriverName() === 'sqlite') {
                foreach ($connection->select("PRAGMA index_list('".str_replace("'", "''", $prefixed)."')") as $row) {
                    if (($row->name ?? null) === $index || ($row->name ?? null) === $connection->getTablePrefix().$index) {
                        return true;
                    }
                }

                return false;
            }

            return $connection->select(
                'SHOW INDEX FROM `'.$prefixed.'` WHERE Key_name = ?',
                [$index]
            ) !== [];
        } catch (\Throwable $exception) {
            return false;
        }
    }
};
