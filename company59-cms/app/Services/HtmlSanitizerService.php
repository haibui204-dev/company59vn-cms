<?php

namespace App\Services;

class HtmlSanitizerService
{
    /**
     * Clean rich HTML text while preserving basic formatting tags and stripping XSS vectors.
     */
    public static function clean(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        // Primary: HTMLPurifier with a tight allowlist (config/purifier.php -> company59_content).
        if (function_exists('clean')) {
            try {
                return trim(clean($html, 'company59_content'));
            } catch (\Throwable $e) {
                // fall through to legacy regex cleaner
            }
        }

        // Legacy regex fallback (defense-in-depth)
        $html = preg_replace('/<(script|object|embed|applet|meta|link|style|iframe)[^>]*>.*?<\/\\1>/is', '', $html);
        $html = preg_replace('/<iframe\b[^>]*\/?>/is', '', $html);
        $html = preg_replace('/\s*on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/(href|src)\s*=\s*["\']\s*javascript:[^"\']*["\']/i', '', $html);

        return trim($html);
    }

    /**
     * Sanitize and format embeddable iframe strings (such as Google Maps).
     */
    public static function sanitizeIframe(?string $iframe): string
    {
        if (empty($iframe)) {
            return '';
        }

        $trimmed = trim($iframe);

        // Check if full <iframe> tag was provided
        if (preg_match('/<iframe[^>]*src=["\'](https?:\/\/(?:[a-z0-9-]+\.)*(?:google\.com\/maps|maps\.google\.com)[^"\']*)["\'][^>]*>(?:<\/iframe>)?/is', $trimmed, $matches)) {
            $src = htmlspecialchars_decode($matches[1], ENT_QUOTES);
            return '<iframe src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
        }

        // Check if raw URL was provided
        if (preg_match('/^https?:\/\/(?:[a-z0-9-]+\.)*(?:google\.com\/maps|maps\.google\.com)\/[^\s"\'<>]+$/i', $trimmed)) {
            $src = htmlspecialchars_decode($trimmed, ENT_QUOTES);
            return '<iframe src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
        }

        return '';
    }
}
