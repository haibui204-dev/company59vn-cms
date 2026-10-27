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
     * Tags whose entire content is dropped when extracting a section title.
     */
    private const TITLE_DROP_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'svg', 'math',
        'template', 'noscript', 'frame', 'frameset', 'textarea', 'title', 'xmp',
        'plaintext', 'noembed', 'noframes',
    ];

    /**
     * Google Maps hosts allowed to be embedded on the public contact page.
     */
    private const MAP_EMBED_HOSTS = ['www.google.com', 'maps.google.com'];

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
        $src = self::mapEmbedUrl($iframe);
        if ($src === null) {
            return '';
        }

        return '<iframe src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
    }

    /**
     * Normalize a Google Maps setting into a single approved embed URL.
     *
     * Accepts a bare URL or a legacy full <iframe> snippet, then allows only
     * HTTPS URLs on an exact Google Maps host whose path starts with /maps.
     * Everything else (javascript:, data:, lookalike hosts, extra markup)
     * returns null so the caller can render nothing or a known-safe default.
     */
    public static function mapEmbedUrl(?string $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        $src = null;

        if (preg_match('/<iframe\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\'][^>]*>/is', $raw, $matches)) {
            $src = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (!str_contains($raw, '<') && !str_contains($raw, '>')) {
            $src = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if ($src === null || preg_match('/[\x00-\x1F\x7F]/', $src)) {
            return null;
        }

        // Reject quotes, angle brackets, backticks and whitespace so a value can
        // never break out of the rendered src attribute or smuggle attributes.
        if (preg_match('/[\s"\'<>`\\\\^{}|]/', $src)) {
            return null;
        }

        $parts = parse_url(trim($src));
        if (!is_array($parts)) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if ($scheme !== 'https' || !in_array($host, self::MAP_EMBED_HOSTS, true)) {
            return null;
        }

        if (isset($parts['port']) && !in_array((int) $parts['port'], [443], true)) {
            return null;
        }

        if (!preg_match('#^/maps(?:/|$)#', $path)) {
            return null;
        }

        return trim($src);
    }

    /**
     * Extract a canonical Google Analytics 4 measurement ID (G-XXXXXXXXXX).
     *
     * Legacy settings may contain a full gtag snippet; only the measurement ID
     * is trusted and re-rendered, never the surrounding markup or JavaScript.
     */
    public static function googleAnalyticsId(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (!preg_match('/(?<![A-Za-z0-9_-])(G-[A-Za-z0-9]{4,32})(?![A-Za-z0-9_-])/i', $value, $matches)) {
            return null;
        }

        return strtoupper($matches[1]);
    }

    /**
     * Convert a section title into display-safe parts.
     *
     * Only plain text and bare <span> elements survive; attributes, links and
     * every other tag are removed. Callers print the parts with escaped Blade
     * output, so the CSS highlight is preserved without echoing HTML.
     *
     * @return array<int, array{text: string, highlight: bool}>
     */
    public static function sectionTitleParts(?string $value): array
    {
        $html = trim((string) $value);
        if ($html === '') {
            return [];
        }

        if (!class_exists(\DOMDocument::class)) {
            return self::textParts(self::plainText($html));
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $wrapped = '<?xml encoding="UTF-8"><div id="c59-title-root">' . $html . '</div>';
            if (!$dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD)) {
                return self::textParts(self::plainText($html));
            }

            $root = $dom->getElementById('c59-title-root') ?: $dom->getElementsByTagName('div')->item(0);
            if (!$root) {
                return self::textParts(self::plainText($html));
            }

            $parts = [];
            self::collectTitleParts($root, false, $parts);

            return self::trimTitleParts($parts);
        } catch (\Throwable $e) {
            return self::textParts(self::plainText($html));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * Return a section title as escaped HTML that contains only plain text and
     * bare <span> tags. Used to normalize the value before it is persisted.
     */
    public static function normalizeSectionTitle(?string $value): string
    {
        $html = '';

        foreach (self::sectionTitleParts($value) as $part) {
            $text = htmlspecialchars($part['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html .= $part['highlight'] ? '<span>' . $text . '</span>' : $text;
        }

        return $html;
    }

    /**
     * Decode a normalized section title for display inside an admin input.
     * Blade still escapes the value; this only avoids showing &amp; literally.
     */
    public static function sectionTitleInput(?string $value): string
    {
        return html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Strip all markup from a value while keeping readable text.
     */
    public static function plainText(?string $value): string
    {
        $html = (string) $value;
        if ($html === '') {
            return '';
        }

        $html = preg_replace('/<\s*br\s*\/?\s*>/i', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private static function collectTitleParts(\DOMNode $node, bool $highlight, array &$parts): void
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMText || $child instanceof \DOMCdataSection) {
                self::appendTitlePart($parts, $child->nodeValue ?? '', $highlight);
                continue;
            }

            if (!$child instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::TITLE_DROP_CONTENT_TAGS, true)) {
                continue;
            }

            if ($tag === 'br') {
                self::appendTitlePart($parts, ' ', $highlight);
                continue;
            }

            self::collectTitleParts($child, $highlight || $tag === 'span', $parts);
        }
    }

    private static function appendTitlePart(array &$parts, string $text, bool $highlight): void
    {
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        if ($text === '') {
            return;
        }

        $last = count($parts) - 1;

        if ($last >= 0 && $parts[$last]['highlight'] === $highlight) {
            $combined = $parts[$last]['text'] . $text;
            $parts[$last]['text'] = preg_replace('/ {2,}/', ' ', $combined) ?? $combined;

            return;
        }

        $parts[] = ['text' => $text, 'highlight' => $highlight];
    }

    /**
     * @param array<int, array{text: string, highlight: bool}> $parts
     * @return array<int, array{text: string, highlight: bool}>
     */
    private static function trimTitleParts(array $parts): array
    {
        if ($parts === []) {
            return [];
        }

        $parts[0]['text'] = ltrim($parts[0]['text']);
        $lastIndex = count($parts) - 1;
        $parts[$lastIndex]['text'] = rtrim($parts[$lastIndex]['text']);

        $result = [];
        foreach ($parts as $part) {
            if ($part['text'] === '') {
                continue;
            }
            $result[] = $part;
        }

        if ($result !== []) {
            $result[0]['text'] = ltrim($result[0]['text']);
            $lastIndex = count($result) - 1;
            $result[$lastIndex]['text'] = rtrim($result[$lastIndex]['text']);
        }

        return array_values(array_filter($result, static fn (array $part): bool => $part['text'] !== ''));
    }

    /**
     * @return array<int, array{text: string, highlight: bool}>
     */
    private static function textParts(string $text): array
    {
        $text = trim($text);

        return $text === '' ? [] : [['text' => $text, 'highlight' => false]];
    }
}
