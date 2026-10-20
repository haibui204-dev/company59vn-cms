<?php

namespace App\Services\Migration;

use App\Services\HtmlSanitizerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class Company59LegacyHtmlNormalizer
{
    protected array $urlRedirectMap = [];
    protected array $mediaFileMap = [];

    public function __construct()
    {
        $this->loadRedirectMap();
        $this->loadMediaMap();
    }

    /**
     * Normalize legacy HTML or rich text into clean semantic markup.
     */
    public function normalize(string $html, string $context = 'general'): string
    {
        if (trim($html) === '') {
            return '';
        }

        // 1. Detect and decode double-escaped or entity-encoded HTML
        $html = $this->decodeEntitiesIfNeeded($html);

        // 2. Remove legacy layout wrappers and theme containers
        $html = $this->stripLegacyWrappers($html);

        // 3. Remove inline styles and typography corruptions
        $html = $this->stripPresentationStyles($html);

        // 4. Rewrite legacy media URLs to local storage
        $html = $this->rewriteMediaUrls($html);

        // 5. Rewrite legacy internal links to canonical CMS routes
        $html = $this->rewriteInternalLinks($html);

        // 6. Normalize typography and whitespace
        $html = $this->normalizeTypographyAndSpacing($html);

        // 7. Sanitize via server-side strict allowlist
        $html = HtmlSanitizerService::clean($html);

        return trim($html);
    }

    /**
     * Safely detect and decode HTML entities if markup was escaped.
     */
    public function decodeEntitiesIfNeeded(string $text): string
    {
        $trimmed = trim($text);
        if (
            str_starts_with($trimmed, '&lt;') ||
            str_contains($trimmed, '&lt;div') ||
            str_contains($trimmed, '&lt;p') ||
            str_contains($trimmed, '&lt;span') ||
            str_contains($trimmed, '&lt;img') ||
            str_contains($trimmed, '&lt;h') ||
            str_contains($trimmed, '&lt;table')
        ) {
            $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            // Check for secondary double encoding
            if (str_contains($decoded, '&lt;div') || str_contains($decoded, '&lt;p')) {
                $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            return $decoded;
        }

        return $text;
    }

    /**
     * Remove layout-specific OpenCart containers (e.g. content-member, member-box, scrollB).
     */
    public function stripLegacyWrappers(string $html): string
    {
        // Strip specific legacy wrapper class tags while preserving inner content
        $wrappers = [
            'content-member',
            'member-box',
            'block-content',
            'scrollB',
            'member-pic',
            'box-content',
            'detail-content',
            'main-column',
        ];

        foreach ($wrappers as $w) {
            // Remove empty decorative divs like <div class="block-content"></div>
            $html = preg_replace('/<div\s+class=["\'][^"\']*' . preg_quote($w, '/') . '[^"\']*["\'][^>]*>\s*<\/div>/is', '', $html);
            // Unwrap container divs
            $html = preg_replace('/<div\s+class=["\'][^"\']*' . preg_quote($w, '/') . '[^"\']*["\'][^>]*>(.*?)<\/div>/is', '$1', $html);
        }

        // Unwrap any remaining non-semantic <div> tags
        $html = preg_replace('/<div[^>]*>(.*?)<\/div>/is', '$1', $html);
        $html = preg_replace('/<\/?div[^>]*>/i', '', $html);

        return $html;
    }

    /**
     * Strip obsolete inline presentation styles and pixel corruptions.
     */
    public function stripPresentationStyles(string $html): string
    {
        // Remove style attributes completely from all tags
        $html = preg_replace('/\s+style=["\'][^"\']*["\']/i', '', $html);

        // Remove font tags entirely but keep text
        $html = preg_replace('/<font[^>]*>(.*?)<\/font>/is', '$1', $html);

        // Unwrap all spans
        $html = preg_replace('/<\/?span[^>]*>/i', '', $html);

        // Clean redundant break tags and unclosed tags
        $html = preg_replace('/<br\s*\/?>\s*<br\s*\/?>\s*<br\s*\/?>+/i', '<br><br>', $html);

        return $html;
    }

    /**
     * Rewrite legacy company59.vn and relative media URLs to local media library.
     */
    public function rewriteMediaUrls(string $html): string
    {
        return preg_replace_callback(
            '/<img\s+([^>]*?)src=["\']([^"\']+)["\']([^>]*?)>/i',
            function ($matches) {
                $before = $matches[1];
                $src = $matches[2];
                $after = $matches[3];

                $filename = basename(urldecode(parse_url($src, PHP_URL_PATH) ?? ''));
                $newUrl = '/uploads/migration_company59/' . $filename;

                // If exists in public/uploads/migration_company59
                if (isset($this->mediaFileMap[$filename])) {
                    $newUrl = $this->mediaFileMap[$filename];
                } elseif (File::exists(public_path('uploads/migration_company59/' . $filename))) {
                    $newUrl = '/uploads/migration_company59/' . $filename;
                }

                // Ensure clean alt attribute
                $cleanAlt = pathinfo($filename, PATHINFO_FILENAME);
                if (!preg_match('/alt=["\'][^"\']*["\']/i', $before . $after)) {
                    $before .= ' alt="' . htmlspecialchars($cleanAlt, ENT_QUOTES) . '"';
                }

                return "<img {$before} src=\"{$newUrl}\" {$after}>";
            },
            $html
        );
    }

    /**
     * Rewrite legacy internal links (e.g. /cong-trinh-xay-dung.html) to canonical routes.
     */
    public function rewriteInternalLinks(string $html): string
    {
        return preg_replace_callback(
            '/<a\s+([^>]*?)href=["\']([^"\']+)["\']([^>]*?)>/i',
            function ($matches) {
                $before = $matches[1];
                $href = $matches[2];
                $after = $matches[3];

                $parsed = parse_url($href);
                $path = $parsed['path'] ?? '';
                $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
                $lookup = $path . $query;

                if (isset($this->urlRedirectMap[$lookup])) {
                    $href = $this->urlRedirectMap[$lookup];
                } elseif (isset($this->urlRedirectMap[$path])) {
                    $href = $this->urlRedirectMap[$path];
                } elseif (str_contains($href, 'company59.vn')) {
                    $extractedPath = parse_url($href, PHP_URL_PATH) ?? '/';
                    $href = $this->urlRedirectMap[$extractedPath] ?? $extractedPath;
                }

                return "<a {$before} href=\"{$href}\" {$after}>";
            },
            $html
        );
    }

    /**
     * Clean typography, excessive break tags, and empty elements.
     */
    public function normalizeTypographyAndSpacing(string $html): string
    {
        // Replace 3+ consecutive <br> with two <br>
        $html = preg_replace('/(<br\s*\/?>\s*){3,}/i', '<br><br>', $html);

        // Remove empty paragraphs
        $html = preg_replace('/<p>\s*(&nbsp;|\s)*<\/p>/i', '', $html);

        // Remove empty spans or divs
        $html = preg_replace('/<(span|div)>\s*<\/\1>/i', '', $html);

        // Clean &nbsp; inside paragraphs when it's the only content
        $html = str_replace('<p>&nbsp;</p>', '', $html);

        // Normalize multiple spaces
        $html = preg_replace('/[ \t]+/', ' ', $html);

        return $html;
    }

    /**
     * Extract structured fields from raw text / HTML for member subsidiaries.
     */
    public function extractSubsidiaryStructuredData(string $rawText): array
    {
        $data = [
            'address' => null,
            'phone'   => null,
            'mission' => null,
        ];

        $lines = explode("\n", $rawText);
        foreach ($lines as $line) {
            $l = trim($line);
            if (preg_match('/Trụ sở\s*(?:của xí nghiệp)?:\s*(.*)/i', $l, $m)) {
                $data['address'] = trim($m[1]);
            }
            if (preg_match('/Điện thoại:\s*(.*)/i', $l, $m)) {
                $data['phone'] = trim($m[1]);
            }
        }

        return $data;
    }

    protected function loadRedirectMap(): void
    {
        if (DB::getSchemaBuilder()->hasTable('redirects')) {
            try {
                $this->urlRedirectMap = DB::table('redirects')
                    ->where('is_active', 1)
                    ->pluck('target_path', 'source_path')
                    ->toArray();
            } catch (\Throwable $e) {
                $this->urlRedirectMap = [];
            }
        }
    }

    protected function loadMediaMap(): void
    {
        if (DB::getSchemaBuilder()->hasTable('media')) {
            try {
                $records = DB::table('media')->get(['file_name', 'file_path']);
                foreach ($records as $r) {
                    $this->mediaFileMap[$r->file_name] = '/' . ltrim($r->file_path, '/');
                }
            } catch (\Throwable $e) {
                $this->mediaFileMap = [];
            }
        }
    }
}
