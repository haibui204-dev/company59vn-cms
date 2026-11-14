<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * Single resolution pipeline for the four public detail routes.
 *
 * Before this service the four controllers carried the same 55-line copy:
 * canonical slug, numeric legacy id, OpenCart url_alias, old redirect target,
 * then category fallback. Keeping the pipeline here guarantees every route
 * answers a legacy URL with the same status code and redirect target.
 */
final class SlugResolutionService
{
    /**
     * Detail prefixes that also accept a listing category slug.
     *
     * @var array<string, array{module_type: string, route: string}>
     */
    private const CATEGORY_FALLBACK = [
        SlugService::PROJECT => ['module_type' => 'congtrinhxaydung', 'route' => 'projects.index'],
        SlugService::NEWS => ['module_type' => 'news', 'route' => 'news.index'],
    ];

    /**
     * Resolve a public detail URL to an entity, a redirect, or a 404.
     *
     * @param  array<int, string>  $with
     */
    public static function resolve(string $type, string $slug, array $with = []): SlugResolution
    {
        // B-13: the route also carries {locale}, so Laravel's positional
        // resolution can pass the locale first. Read the named route value.
        $slug = (string) (request()->route('slug') ?: $slug);
        $config = SlugService::config($type);

        // 1. Canonical slug: one indexed lookup, no full-table loop (B-08).
        $entity = SlugService::findBySlug($type, $slug, $with);

        if ($entity !== null) {
            return SlugResolution::found($entity);
        }

        // 2. Legacy numeric id or `<slug>-<id>` / `<id>-<slug>` -> 301.
        $legacyId = SlugService::legacyId($slug);

        if ($legacyId !== null) {
            $entity = $config['model']::query()
                ->with($with)
                ->where('status', 1)
                ->find($legacyId);

            if ($entity !== null) {
                return SlugResolution::found($entity, self::canonicalRedirect($entity));
            }
        }

        // 3. Legacy OpenCart url_alias under the detail prefix -> 301.
        $entity = SlugService::findByLegacyAlias($type, $slug);

        if ($entity !== null) {
            return SlugResolution::found($entity, self::canonicalRedirect($entity));
        }

        // 4. A direct hit on an old redirect row's target path -> 301.
        $entity = SlugService::findByRedirectTarget($type, ($config['prefixes'][0] ?? '').$slug);

        if ($entity !== null) {
            return SlugResolution::found($entity, self::canonicalRedirect($entity));
        }

        // 5. A category slug still lands on the filtered list.
        $category = self::category($type, $slug);

        if ($category !== null) {
            return SlugResolution::redirect(
                redirect()->route(self::CATEGORY_FALLBACK[$type]['route'], ['cat' => $category->slug])
            );
        }

        return SlugResolution::missing();
    }

    private static function canonicalRedirect(Model $entity): ?RedirectResponse
    {
        return SlugService::canonicalRedirect($entity, null, locale_prefix());
    }

    private static function category(string $type, string $slug): ?Category
    {
        if (! isset(self::CATEGORY_FALLBACK[$type])) {
            return null;
        }

        return Category::where('module_type', self::CATEGORY_FALLBACK[$type]['module_type'])
            ->where('status', 1)
            ->where('slug', $slug)
            ->first();
    }
}
