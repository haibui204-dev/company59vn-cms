<?php

namespace App\Services;

class UploadValidator
{
    public const MEDIA_ALLOW = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
    public const IMAGE_ALLOW = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /**
     * Validate an uploaded file using server-side detection only.
     * Returns ['mime' => ..., 'ext' => ...] or null on failure.
     */
    public static function validate(\Illuminate\Http\UploadedFile $file, array $allow): ?array
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (finfo_file($finfo, $realPath) ?: '') : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!in_array($mime, $allow, true)) {
            return null;
        }

        // For images, getimagesize must succeed (reject polyglots).
        if (str_starts_with($mime, 'image/')) {
            $info = @getimagesize($realPath);
            if (!$info) {
                return null;
            }
        }

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];

        return ['mime' => $mime, 'ext' => $extMap[$mime] ?? 'bin'];
    }

    /**
     * Validate and normalize an upload. Images must be successfully re-encoded
     * (fail closed when GD is unavailable); PDFs pass through unchanged.
     */
    public static function normalize(\Illuminate\Http\UploadedFile $file, array $allow): ?array
    {
        $validated = self::validate($file, $allow);
        if (!$validated) {
            return null;
        }

        if (str_starts_with($validated['mime'], 'image/')) {
            if (!self::reencode($file->getRealPath(), $validated['mime'])) {
                return null;
            }

            // Re-detect after re-encoding so the stored MIME/extension reflect bytes on disk.
            $validated = self::validate($file, $allow);
            if (!$validated) {
                return null;
            }
        }

        return $validated;
    }

    public static function reencode(string $path, string $mime): bool
    {
        if (!extension_loaded('gd')) {
            return false;
        }
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/gif'  => @imagecreatefromgif($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null,
            default      => null,
        };
        if (!$img) {
            return false;
        }
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($img, $path, 90),
            'image/png'  => imagepng($img, $path, 6),
            'image/gif'  => imagegif($img, $path),
            'image/webp' => function_exists('imagewebp') ? imagewebp($img, $path, 90) : false,
            default      => false,
        };
        imagedestroy($img);
        return (bool) $ok;
    }
}