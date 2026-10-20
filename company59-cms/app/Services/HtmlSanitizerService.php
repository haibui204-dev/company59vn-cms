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

        // 1. Remove dangerous script, object, embed, applet tags and their contents
        $html = preg_replace('/<(script|object|embed|applet|meta|link|style)[^>]*>.*?<\/\\1>/is', '', $html);

        // 2. Remove inline event handlers (e.g. onload=, onclick=, onerror=, onmouseover=)
        $html = preg_replace('/\s*on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        // 3. Remove javascript: pseudo-protocol from href or src
        $html = preg_replace('/(href|src)\s*=\s*["\']\s*javascript:[^"\']*["\']/i', '', $html);

        // 4. Strip data: URIs in script contexts
        $html = preg_replace('/(src)\s*=\s*["\']\s*data:text\/html[^"\']*["\']/i', '', $html);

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
