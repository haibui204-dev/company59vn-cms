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
        $src = null;

        // Extract src from a full <iframe> tag if provided.
        if (preg_match('/<iframe\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\'][^>]*>/is', $trimmed, $matches)) {
            $src = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (!str_contains($trimmed, '<')) {
            $src = html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if ($src === null) {
            return '';
        }

        $parts = parse_url($src);
        if (!is_array($parts)) {
            return '';
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        // Exact host allowlist (no suffix/lookalike hosts).
        if (!in_array($host, ['maps.google.com', 'www.google.com', 'google.com'], true)) {
            return '';
        }

        if ($host === 'maps.google.com') {
            if (!str_starts_with($path, '/maps')) {
                return '';
            }
        } else {
            if (!str_starts_with($path, '/maps')) {
                return '';
            }
        }

        return '<iframe src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
    }
}
