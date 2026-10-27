<?php

namespace App\Support;

/**
 * Immutable per-page SEO metadata resolved by App\Services\SeoPresenter.
 *
 * Views never invent a title/description/canonical: they render this object,
 * so the same policy applies to the homepage, listings, details and the
 * English locale tree.
 */
final class SeoMeta
{
    /**
     * @param  array<string, string>  $alternates  hreflang => absolute URL
     * @param  array<int, array<string, mixed>>  $schema  JSON-LD graph nodes
     * @param  array<int, array{name: string, url: string}>  $breadcrumbs
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public string $robots,
        public string $ogType,
        public string $ogImage,
        public int $ogImageWidth,
        public int $ogImageHeight,
        public array $alternates,
        public string $locale,
        public string $localeAlternate,
        public array $schema = [],
        public array $breadcrumbs = [],
        public ?string $publishedTime = null,
        public ?string $modifiedTime = null,
        public ?string $ogTitle = null,
        public ?string $ogDescription = null,
    ) {}

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
