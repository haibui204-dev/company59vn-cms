<?php

namespace App\Services;

use App\Support\SeoMeta;
use Illuminate\Database\Eloquent\Model;

/**
 * B-13: title, description, Open Graph and hreflang metadata builder.
 *
 * SeoPresenter delegates here so the public presenter stays a stable facade.
 * Length limits and the default social card are the single source of truth
 * for the 60/160 character policy and the 1200x630 Open Graph image.
 */
class SeoMetaBuilder
{
    public const TITLE_LIMIT = 60;

    public const DESCRIPTION_LIMIT = 160;

    public const OG_WIDTH = 1200;

    public const OG_HEIGHT = 630;

    public const OG_IMAGE = 'images/og/company59-og-1200x630.jpg';

    public function __construct(private SeoAlternateBuilder $alternates)
    {
    }

    public function siteName(int $langId): string
    {
        return LanguageService::isEnglish($langId)
            ? 'Company 59 - Ministry of National Defence'
            : 'Công ty TNHH MTV 59 - Bộ Quốc Phòng';
    }

    public function langCode(int $langId): string
    {
        return LanguageService::isEnglish($langId) ? 'en' : 'vi';
    }

    /**
     * @param  array<int, array<string, mixed>>  $schema
     * @param  array<int, array{name: string, url: string}>  $breadcrumbs
     */
    public function make(
        int $langId,
        string $title,
        string $description,
        string $canonical,
        string $robots,
        string $ogType,
        array $schema,
        array $breadcrumbs,
        ?string $ogImage = null,
        int $ogWidth = self::OG_WIDTH,
        int $ogHeight = self::OG_HEIGHT,
        ?string $publishedTime = null,
        ?string $modifiedTime = null,
        bool $enAlternate = true,
        ?string $ogTitle = null,
        ?string $ogDescription = null
    ): SeoMeta {
        $ogImage ??= asset_versioned(self::OG_IMAGE);

        return new SeoMeta(
            title: $this->limit($this->plain($title), self::TITLE_LIMIT),
            description: $this->limit($this->plain($description), self::DESCRIPTION_LIMIT),
            canonical: $canonical,
            robots: $robots,
            ogType: $ogType,
            ogImage: $ogImage,
            ogImageWidth: $ogWidth,
            ogImageHeight: $ogHeight,
            alternates: $this->alternates->alternates($canonical, $langId, $enAlternate),
            locale: $this->langCode($langId),
            localeAlternate: LanguageService::isEnglish($langId) ? 'vi' : 'en',
            schema: $schema,
            breadcrumbs: $breadcrumbs,
            publishedTime: $publishedTime,
            modifiedTime: $modifiedTime,
            ogTitle: $ogTitle,
            ogDescription: $ogDescription,
        );
    }

    public function hasEnglish(Model $entity): bool
    {
        try {
            if ($entity->relationLoaded('descriptions')) {
                return $entity->descriptions->contains(
                    static fn ($description): bool => LanguageService::isEnglish((int) ($description->language_id ?? 0))
                        && trim((string) ($description->name ?? '')) !== ''
                );
            }

            return $entity->descriptions()
                ->where('language_id', 2)
                ->whereNotNull('name')
                ->where('name', '!=', '')
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    public function ogImageFor(Model $entity): array
    {
        $candidates = array_filter([
            (string) ($entity->image_og ?? ''),
            (string) ($entity->image ?? ''),
        ]);

        foreach ($candidates as $candidate) {
            // og:image:type is emitted as image/jpeg, so only a local JPEG
            // can be accepted as an entity social card.
            if (preg_match('#^https?://#i', $candidate) || ! preg_match('/\.jpe?g$/i', $candidate)) {
                continue;
            }

            $full = public_path(ltrim($candidate, '/'));

            if (! is_file($full)) {
                continue;
            }

            $size = @getimagesize($full);

            if ($size !== false && (int) $size[0] === self::OG_WIDTH && (int) $size[1] === self::OG_HEIGHT) {
                return [asset_versioned($candidate), self::OG_WIDTH, self::OG_HEIGHT];
            }
        }

        return [asset_versioned(self::OG_IMAGE), self::OG_WIDTH, self::OG_HEIGHT];
    }

    public function titleWithBrand(string $title, int $langId): string
    {
        $title = $this->plain($title);

        if ($title === '') {
            $title = $this->siteName($langId);
        }

        $brand = LanguageService::isEnglish($langId) ? 'Company 59' : 'Công ty 59';

        if (mb_stripos($title, $brand) !== false || mb_stripos($title, 'Company 59') !== false || mb_stripos($title, 'Công ty TNHH MTV 59') !== false) {
            return $this->limit($title, self::TITLE_LIMIT);
        }

        $candidate = $title.' | '.$brand;

        return mb_strlen($candidate) <= self::TITLE_LIMIT
            ? $candidate
            : $this->limit($title, self::TITLE_LIMIT);
    }

    public function describe(string $primary, string $secondary, int $langId): string
    {
        $text = $this->plain($primary);

        if (mb_strlen($text) < 60) {
            $text = trim($text.' '.$this->plain($secondary));
        }

        if (mb_strlen($text) < 60) {
            $text = trim($text.' '.(LanguageService::isEnglish($langId)
                ? 'Official information from Company 59 - Ministry of National Defence.'
                : 'Thông tin chính thức từ Công ty TNHH MTV 59 - Bộ Quốc Phòng.'));
        }

        return $this->limit($text, self::DESCRIPTION_LIMIT);
    }

    public function plain(?string $value): string
    {
        $value = (string) $value;
        $value = str_replace(["\xc2\xa0", '&nbsp;'], ' ', $value);
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+([,.;:!?])/u', '$1', $value) ?? '';

        return trim($value);
    }

    public function limit(string $value, int $limit): string
    {
        $value = trim($value);

        if ($limit <= 0 || mb_strlen($value) <= $limit) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, $limit - 1)).'…';
    }
}
