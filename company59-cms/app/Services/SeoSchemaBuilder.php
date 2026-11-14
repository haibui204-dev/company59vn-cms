<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;

/**
 * B-13: JSON-LD graph builder for SeoPresenter.
 *
 * Keeps Organization, WebSite, WebPage, BreadcrumbList, Article and JobPosting
 * nodes in one place while the facade keeps the public presenter API stable.
 */
class SeoSchemaBuilder
{
    public function __construct(
        private SeoMetaBuilder $meta,
        private SeoAlternateBuilder $alternates
    ) {
    }

    public function webPageNode(string $name, string $description, string $canonical, int $langId): array
    {
        return [
            '@type' => 'WebPage',
            '@id' => $canonical.'#webpage',
            'url' => $canonical,
            'name' => $this->meta->limit($this->meta->plain($name), 110),
            'description' => $description,
            'inLanguage' => $this->inLanguage($langId),
            'isPartOf' => ['@id' => $this->alternates->siteRoot().'#website'],
        ];
    }

    public function articleSchema(
        Model $entity,
        string $name,
        string $description,
        string $canonical,
        string $ogImage,
        int $langId
    ): array {
        $orgId = $this->alternates->siteRoot().'#organization';
        $published = $entity->created_at?->toIso8601String() ?? now()->toIso8601String();
        $modified = $entity->updated_at?->toIso8601String() ?? $published;

        return [
            '@type' => 'Article',
            '@id' => $canonical.'#article',
            'headline' => $this->meta->limit($this->meta->plain($name), 110),
            'description' => $description,
            'image' => [$ogImage],
            'datePublished' => $published,
            'dateModified' => $modified,
            'inLanguage' => $this->inLanguage($langId),
            'author' => ['@id' => $orgId],
            'publisher' => ['@id' => $orgId],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function baseSchema(int $langId): array
    {
        return [
            $this->organizationSchema($langId),
            $this->websiteSchema($langId),
        ];
    }

    public function organizationSchema(int $langId): array
    {
        $root = $this->alternates->siteRoot();
        $hotline = (string) Setting::getByKey('config_hotline', '(024) 3845 5959');
        $phone = $this->firstPhone($hotline);
        $email = (string) Setting::getByKey('config_email', 'info@company59.vn');
        $address = (string) Setting::getByKey(
            LanguageService::isEnglish($langId) ? 'config_address_en' : 'config_address',
            'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội'
        );
        // Use the committed mark, not a settings lookup: the contact page and
        // footer already own the visual logo, and JSON-LD must stay one query
        // cheaper than the B-08 bounded detail budget allows.
        $logo = asset_versioned('uploads/migration_company59/0073_logo-vi.png');

        $node = [
            '@type' => 'GovernmentOrganization',
            '@id' => $root.'#organization',
            'name' => $this->meta->siteName(1),
            'alternateName' => 'Company 59 - Ministry of National Defence',
            'url' => $root,
            'logo' => $logo,
            'image' => asset_versioned(SeoMetaBuilder::OG_IMAGE),
            'description' => 'Tổng Công ty 59 - Bộ Quốc Phòng là doanh nghiệp quân đội chuyên thi công công trình quốc phòng, dân dụng, công nghiệp và hạ tầng kỹ thuật.',
            'telephone' => $phone,
            'email' => $email,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $address,
                'addressCountry' => 'VN',
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => $phone,
                'email' => $email,
                'contactType' => 'customer service',
                'areaServed' => 'VN',
                'availableLanguage' => ['Vietnamese', 'English'],
            ],
        ];

        return $node;
    }

    public function websiteSchema(int $langId): array
    {
        $root = $this->alternates->siteRoot();

        return [
            '@type' => 'WebSite',
            '@id' => $root.'#website',
            'url' => $root,
            'name' => $this->meta->siteName(1),
            'inLanguage' => $this->inLanguage($langId),
            'publisher' => ['@id' => $root.'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => url('/tim-kiem').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $crumbs
     */
    public function breadcrumbSchema(array $crumbs): array
    {
        $items = [];

        foreach (array_values($crumbs) as $position => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ];
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => ($crumbs[count($crumbs) - 1]['url'] ?? $this->alternates->siteRoot()).'#breadcrumb',
            'itemListElement' => $items,
        ];
    }

    /**
     * @param  iterable<int, \App\Models\Recruitment>  $jobs
     * @return array<int, array<string, mixed>>
     */
    public function jobPostingNodes(iterable $jobs, string $canonical, int $langId): array
    {
        $address = (string) Setting::getByKey(
            LanguageService::isEnglish($langId) ? 'config_address_en' : 'config_address',
            'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội'
        );

        $nodes = [];

        foreach ($jobs as $job) {
            $jobDesc = $job->description($langId);
            $jobTitle = $this->meta->plain($jobDesc?->title ?? '');

            if ($jobTitle === '') {
                continue;
            }

            $node = [
                '@type' => 'JobPosting',
                '@id' => $canonical.'#job-'.$job->recruitment_id,
                'title' => $jobTitle,
                'description' => $this->meta->describe(
                    $jobDesc?->description ?? $jobDesc?->requirements ?? $jobDesc?->benefits ?? '',
                    $jobTitle,
                    $langId
                ),
                'datePosted' => $job->created_at?->toIso8601String() ?? now()->toIso8601String(),
                'employmentType' => 'FULL_TIME',
                'identifier' => [
                    '@type' => 'PropertyValue',
                    'name' => $this->meta->siteName($langId),
                    'value' => (string) $job->recruitment_id,
                ],
                'hiringOrganization' => [
                    '@type' => 'Organization',
                    'name' => $this->meta->siteName($langId),
                    'sameAs' => $this->alternates->siteRoot(),
                ],
                'jobLocation' => [
                    '@type' => 'Place',
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => $address,
                        'addressCountry' => 'VN',
                    ],
                ],
                'url' => $canonical,
            ];

            if ($job->deadline !== null) {
                try {
                    $node['validThrough'] = \Carbon\Carbon::parse($job->deadline)->endOfDay()->toIso8601String();
                } catch (\Throwable $e) {
                    // A malformed legacy deadline must not break the page.
                }
            }

            $nodes[] = $node;
        }

        return $nodes;
    }

    private function firstPhone(string $value): string
    {
        $parts = preg_split('/\s*[-–—,;]\s*/u', trim($value));

        return trim((string) ($parts[0] ?? $value)) ?: $value;
    }

    private function inLanguage(int $langId): string
    {
        return LanguageService::isEnglish($langId) ? 'en-US' : 'vi-VN';
    }
}
