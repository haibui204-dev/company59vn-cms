<?php

namespace App\Support;

/**
 * B-09: clamp public API pagination values before they reach the query builder.
 */
final class QueryLimit
{
    public const DEFAULT_PER_PAGE = 9;
    public const MAX_PER_PAGE = 50;

    public static function perPage(mixed $value, int $default = self::DEFAULT_PER_PAGE, int $max = self::MAX_PER_PAGE): int
    {
        $default = max(1, min($default, max(1, $max)));

        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === null || $value === '' || ! is_numeric($value)) {
            return $default;
        }

        return max(1, min((int) $value, max(1, $max)));
    }
}
