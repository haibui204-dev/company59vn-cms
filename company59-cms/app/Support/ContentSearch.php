<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * B-11 content search strategy.
 *
 * MySQL has FULLTEXT indexes on the description columns (see the
 * `..._add_data_integrity_indexes` migration); SQLite does not. The helper
 * keeps one call site for both drivers:
 *
 * - MySQL + a term of at least 3 characters uses `MATCH ... AGAINST` when the
 *   configured FULLTEXT index covers exactly the requested column list;
 * - everything else (SQLite, short terms, FULLTEXT disabled) falls back to the
 *   previous indexed-LIKE behaviour, with `%`, `_` and `\` escaped.
 *
 * MySQL's default InnoDB minimum token size is 3, so shorter terms must use
 * the LIKE fallback or they would silently return no rows.
 */
class ContentSearch
{
    /**
     * Apply a search term to one or more columns of a query builder.
     *
     * @param  array<int, string>  $columns
     */
    public static function apply(Builder $query, array $columns, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query->whereRaw('1 = 0');
        }

        if (self::canUseFullText($term)) {
            return $query->whereFullText($columns, $term);
        }

        $like = self::likeTerm($term);

        return $query->where(function (Builder $builder) use ($columns, $like) {
            foreach ($columns as $column) {
                $builder->orWhere($column, 'like', $like);
            }
        });
    }

    /**
     * Escape LIKE wildcards for a plain `LIKE` comparison.
     */
    public static function likeTerm(string $term): string
    {
        return '%' . addcslashes(trim($term), '%_\\') . '%';
    }

    /**
     * Whether the current driver can use a FULLTEXT index for this term.
     */
    public static function canUseFullText(string $term): bool
    {
        if (! (bool) config('cms.search.fulltext', true)) {
            return false;
        }

        if (DB::connection()->getDriverName() !== 'mysql') {
            return false;
        }

        return mb_strlen(trim($term)) >= 3;
    }
}
