<?php

namespace App\Services;

class HtmlSanitizerService
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'i', 'em', 'u', 'a', 'ul', 'ol', 'li',
        'blockquote', 'h2', 'h3', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'img',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'a'   => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
    ];

    private const DROP_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'meta', 'link',
        'base', 'form', 'input', 'button', 'textarea', 'select', 'option', 'svg',
        'math', 'template', 'noscript', 'frame', 'frameset', 'param',
    ];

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
                // Fall through to the fail-closed DOM allowlist below.
            }
        }

        return self::cleanFallback($html);
    }

    /**
     * Fail-closed fallback when HTMLPurifier is unavailable or throws.
     *
     * The fallback parses the fragment, drops active-content tags entirely and
     * unwraps unknown formatting tags. Only allowlisted attributes survive and
     * URL-bearing attributes must use http(s), mailto, or a safe relative path.
     */
    public static function cleanFallback(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        if (!class_exists(\DOMDocument::class)) {
            return self::escapePlainText($html);
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $wrapped = '<?xml encoding="UTF-8"><div id="c59-root">' . $html . '</div>';
            if (!$dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD)) {
                return self::escapePlainText($html);
            }

            $root = $dom->getElementById('c59-root');
            if (!$root) {
                $root = $dom->getElementsByTagName('div')->item(0);
            }
            if (!$root) {
                return self::escapePlainText($html);
            }

            self::sanitizeNode($root);

            $output = '';
            foreach ($root->childNodes as $child) {
                $output .= $dom->saveHTML($child);
            }

            return trim($output);
        } catch (\Throwable $e) {
            return self::escapePlainText($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function sanitizeNode(\DOMNode $node): void
    {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);

            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if ($child instanceof \DOMText) {
                continue;
            }
            if (!$child instanceof \DOMElement) {
                $node->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                if (in_array($tag, self::DROP_TAGS, true)) {
                    $node->removeChild($child);
                    continue;
                }

                // Unwrap unknown harmless tags so their text content survives.
                self::sanitizeNode($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::sanitizeNode($child);

            $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
            $remove = [];
            foreach ($child->attributes as $attribute) {
                $name = strtolower($attribute->name);
                if (!in_array($name, $allowed, true) || str_starts_with($name, 'on')) {
                    $remove[] = $attribute->name;
                    continue;
                }
                if (in_array($name, ['href', 'src'], true) && !self::isSafeUrl($attribute->value, $tag)) {
                    $remove[] = $attribute->name;
                }
                if ($name === 'target' && !in_array(strtolower($attribute->value), ['_blank', '_self', '_top'], true)) {
                    $remove[] = $attribute->name;
                }
            }

            foreach ($remove as $name) {
                $child->removeAttribute($name);
            }
        }
    }

    private static function isSafeUrl(string $value, string $tag): bool
    {
        $url = strtolower(trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $url = preg_replace('/[\x00-\x20]+/', '', $url) ?? '';

        if ($url === '' || str_contains($url, 'javascript:') || str_contains($url, 'vbscript:')
            || str_contains($url, 'data:') || str_contains($url, 'file:')) {
            return false;
        }

        if (str_starts_with($url, '//') || str_starts_with($url, '/') || preg_match('/^[a-z]:[\\\\\/]/', $url)) {
            return false;
        }
        if (preg_match('/^[a-z][a-z0-9+.-]*:/', $url)) {
            return (bool) preg_match('#^(https?://|mailto:)#', $url);
        }

        return true;
    }

    private static function escapePlainText(string $html): string
    {
        return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
