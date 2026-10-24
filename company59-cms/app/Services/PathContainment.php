<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Shared containment guard for database-stored file paths.
 *
 * All entry points (media deletion, CV download/delete/ZIP, banner image
 * references) use this helper instead of ad-hoc string checks. Resolved paths
 * must stay inside the expected root; encoded traversal is rejected rather
 * than blindly decoded.
 */
class PathContainment
{
    public static function isSafeRelative(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0")) {
            return false;
        }

        $normalized = str_replace('\\', '/', trim($path));

        if ($normalized === '' || str_starts_with($normalized, '/')) {
            return false;
        }
        if (preg_match('/^[a-zA-Z]:/', $normalized)) {
            return false;
        }
        if (preg_match('#(^|/)\.\.(/|$)#', $normalized)) {
            return false;
        }
        // Reject encoded traversal/control bytes instead of decoding them
        // (avoids null-byte and double-decode bypasses).
        if (preg_match('/%2e|%2f|%5c|%00/i', $normalized)) {
            return false;
        }
        if (str_contains($normalized, '//')) {
            return false;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $normalized)) {
            return false;
        }

        return true;
    }

    /**
     * Resolve a relative path under public/ and require realpath containment.
     *
     * @param string[] $allowedPrefixes Optional first-segment allowlist (e.g. ['uploads']).
     */
    public static function publicPath(string $relative, array $allowedPrefixes = []): ?string
    {
        if (!self::isSafeRelative($relative) || !self::matchesPrefix($relative, $allowedPrefixes)) {
            return null;
        }

        $root = realpath(public_path());
        $candidate = realpath(public_path($relative));

        return self::contained($candidate, $root);
    }

    /**
     * Resolve a relative path on a Laravel disk with realpath containment.
     *
     * @param string[] $allowedPrefixes Optional first-segment allowlist (e.g. ['private/cv']).
     */
    public static function storagePath(string $disk, string $relative, array $allowedPrefixes = []): ?string
    {
        if (!self::isSafeRelative($relative) || !self::matchesPrefix($relative, $allowedPrefixes)) {
            return null;
        }

        try {
            $root = realpath(Storage::disk($disk)->path(''));
            $candidate = realpath(Storage::disk($disk)->path($relative));
        } catch (\Throwable $e) {
            return null;
        }

        return self::contained($candidate, $root);
    }

    /**
     * Accept either a safe relative asset path or a plain https image URL.
     */
    public static function isSafeImageReference(string $value): bool
    {
        $value = trim($value);
        if ($value === '') {
            return true;
        }

        if (preg_match('#^https://[^\s<>"\']+\.(?:jpe?g|png|gif|webp)(?:\?[^\s<>"\']*)?$#i', $value)) {
            return true;
        }

        return self::isSafeRelative($value);
    }

    private static function matchesPrefix(string $path, array $allowedPrefixes): bool
    {
        if (empty($allowedPrefixes)) {
            return true;
        }

        $normalized = str_replace('\\', '/', $path);
        foreach ($allowedPrefixes as $prefix) {
            $prefix = trim(str_replace('\\', '/', $prefix), '/');
            if ($prefix !== '' && ($normalized === $prefix || str_starts_with($normalized, $prefix . '/'))) {
                return true;
            }
        }

        return false;
    }

    private static function contained(?string $candidate, ?string $root): ?string
    {
        if (!$candidate || !$root) {
            return null;
        }

        $root = rtrim(str_replace('\\', '/', $root), '/');
        $candidate = str_replace('\\', '/', $candidate);

        if ($candidate === $root || !str_starts_with($candidate, $root . '/')) {
            return null;
        }

        return $candidate;
    }
}
