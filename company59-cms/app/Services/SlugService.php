<?php

namespace App\Services;

use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\Congtythanhvien;
use App\Models\CongtythanhvienDescription;
use App\Models\Duandautu;
use App\Models\DuandautuDescription;
use App\Models\News;
use App\Models\NewsDescription;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * B-08: single source of truth for canonical detail slugs.
 *
 * Before this service every detail request loaded every active row and looped
 * in PHP. Each content table now has a nullable, uniquely indexed `slug`
 * column; this class resolves a detail URL with one indexed query, derives the
 * one canonical path for an entity and normalises the legacy URL forms
 * (numeric id, `<slug>-<id>`, `<id>-<slug>`, OpenCart url_alias) to a 301.
 *
 * OD-13 (schema change) is still pending owner approval. The migration is
 * reversible; see B08-REPORT.md.
 */
class SlugService
{
    public const PROJECT = 'project';

    public const NEWS = 'news';

    public const INVESTMENT = 'investment';

    public const SUBSIDIARY = 'subsidiary';

    /** Maximum length of the indexed slug column. */
    public const MAX_SLUG_LENGTH = 191;

    /**
     * The four public detail entities.
     *
     * `prefixes` contains the canonical path prefix first and the legacy
     * OpenCart prefixes after it.
     */
    public const TYPES = [
        self::PROJECT => [
            'model' => Congtrinhxaydung::class,
            'description' => CongtrinhxaydungDescription::class,
            'table' => 'congtrinhxaydung',
            'description_table' => 'congtrinhxaydung_description',
            'key' => 'congtrinhxaydung_id',
            'prefix' => 'cong-trinh',
            'prefixes' => ['/cong-trinh/', '/cong-trinh-xay-dung/'],
            'alias_key' => 'congtrinhxaydung_id',
        ],
        self::NEWS => [
            'model' => News::class,
            'description' => NewsDescription::class,
            'table' => 'news',
            'description_table' => 'news_description',
            'key' => 'news_id',
            'prefix' => 'tin-tuc',
            'prefixes' => ['/tin-tuc/'],
            'alias_key' => 'news_id',
        ],
        self::INVESTMENT => [
            'model' => Duandautu::class,
            'description' => DuandautuDescription::class,
            'table' => 'duandautu',
            'description_table' => 'duandautu_description',
            'key' => 'duandautu_id',
            'prefix' => 'du-an-dau-tu',
            'prefixes' => ['/du-an-dau-tu/'],
            'alias_key' => 'duandautu_id',
        ],
        self::SUBSIDIARY => [
            'model' => Congtythanhvien::class,
            'description' => CongtythanhvienDescription::class,
            'table' => 'congtythanhvien',
            'description_table' => 'congtythanhvien_description',
            'key' => 'congtythanhvien_id',
            'prefix' => 'cong-ty-thanh-vien',
            'prefixes' => ['/cong-ty-thanh-vien/'],
            'alias_key' => 'congtythanhvien_id',
        ],
    ];

    public static function config(string $type): array
    {
        if (! isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Unknown slug type: '.$type);
        }

        return self::TYPES[$type];
    }

    /**
     * Find an active entity by its canonical slug. One indexed query.
     *
     * @param  array<int, string>  $with
     */
    public static function findBySlug(string $type, string $slug, array $with = []): ?Model
    {
        $config = self::config($type);

        if ($slug === '' || strlen($slug) > self::MAX_SLUG_LENGTH) {
            return null;
        }

        /** @var Model|null $entity */
        $entity = $config['model']::query()
            ->with($with)
            ->where('status', 1)
            ->where('slug', $slug)
            ->first();

        return $entity;
    }

    public static function canonicalPath(Model $entity): ?string
    {
        $type = self::typeOf($entity);
        $slug = trim((string) ($entity->slug ?? ''));

        if ($type === null || $slug === '') {
            return null;
        }

        return '/'.self::config($type)['prefix'].'/'.rawurlencode($slug);
    }

    /**
     * Canonical path for a type/id pair, used by the legacy `?route=` 301s.
     */
    public static function canonicalPathById(string $type, int|string $entityId): ?string
    {
        $config = self::config($type);

        /** @var Model|null $entity */
        $entity = $config['model']::query()
            ->where($config['key'], $entityId)
            ->where('status', 1)
            ->first();

        return $entity ? self::canonicalPath($entity) : null;
    }

    /**
     * A 301 to the canonical slug when the requested form is not canonical.
     * Returns null when the entity has no slug yet (legacy row), so the caller
     * can keep rendering the old numeric URL instead of looping.
     */
    public static function canonicalRedirect(Model $entity, ?string $requestedSlug = null, string $localePrefix = ''): ?RedirectResponse
    {
        $path = self::canonicalPath($entity);

        if ($path === null) {
            return null;
        }

        if ($requestedSlug !== null && rawurldecode((string) $requestedSlug) === (string) $entity->slug) {
            return null;
        }

        // B-13: a legacy numeric URL requested inside /en stays in /en so the
        // English locale is not silently dropped by the 301.
        return redirect($localePrefix.$path, 301);
    }

    /**
     * Numeric id or the legacy `<slug>-<id>` / `<id>-<slug>` form.
     */
    public static function legacyId(string $value): ?int
    {
        if ($value !== '' && ctype_digit($value)) {
            return (int) $value;
        }

        if (preg_match('/^(\d+)-[a-z0-9-]+$/i', $value, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/^[a-z0-9-]+-(\d+)$/i', $value, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Resolve an OpenCart url_alias row scoped to one entity type.
     *
     * Only used after the indexed slug lookup misses, so the happy path does
     * not pay for it. `link_than_thien` is indexed.
     */
    public static function findByLegacyAlias(string $type, string $slug): ?Model
    {
        if ($slug === '' || ! Schema::hasTable('url_alias_description')) {
            return null;
        }

        $config = self::config($type);
        $rows = DB::table('url_alias_description')
            ->where('link_than_thien', $slug)
            ->get(['query']);

        foreach ($rows as $row) {
            $id = self::entityIdFromQuery($type, (string) $row->query);

            if ($id === null) {
                continue;
            }

            /** @var Model|null $entity */
            $entity = $config['model']::query()
                ->where($config['key'], $id)
                ->where('status', 1)
                ->first();

            if ($entity !== null) {
                return $entity;
            }
        }

        return null;
    }

    /**
     * Resolve an OpenCart query string (`congtrinhxaydung_id=5`).
     *
     * Public so alias cleanup can parse exactly the same query grammar as the
     * resolver instead of using a prefix LIKE that matches `id=1` inside
     * `id=10`.
     */
    public static function entityIdFromQuery(string $type, string $query): ?int
    {
        $key = preg_quote(self::config($type)['alias_key'], '/');

        return preg_match('/(?:^|[?&;\s])'.$key.'=(\d+)/', $query, $matches)
            ? (int) $matches[1]
            : null;
    }

    /**
     * Delete only the url_alias rows that resolve to this entity.
     *
     * B-11: the previous `LIKE "%congtrinhxaydung_id={$id}%"` matched `1`
     * inside `10` and deleted an unrelated project's aliases. Candidate rows
     * are fetched with a prefix index and then filtered with the exact parser
     * used by the resolver, so `1` and `10` cannot collide.
     *
     * @return int Number of alias rows deleted.
     */
    public static function deleteAliasesForEntity(string $type, int|string $entityId): int
    {
        $config = self::config($type);

        $rows = DB::table('url_alias_description')
            ->where('query', 'like', $config['alias_key'].'=%')
            ->get(['url_alias_id', 'query']);

        $deleteIds = [];

        foreach ($rows as $row) {
            if (self::entityIdFromQuery($type, (string) $row->query) === (int) $entityId) {
                $deleteIds[] = $row->url_alias_id;
            }
        }

        if ($deleteIds === []) {
            return 0;
        }

        return DB::table('url_alias_description')
            ->whereIn('url_alias_id', $deleteIds)
            ->delete();
    }

    /**
     * Canonical path for an OpenCart query string (`congtrinhxaydung_id=5`).
     * Used by UrlAliasMiddleware for root-level legacy aliases.
     */
    public static function canonicalPathForAliasQuery(string $query): ?string
    {
        foreach (self::TYPES as $type => $config) {
            $id = self::entityIdFromQuery($type, $query);

            if ($id === null) {
                continue;
            }

            /** @var Model|null $entity */
            $entity = $config['model']::query()
                ->where($config['key'], $id)
                ->where('status', 1)
                ->first();

            return $entity ? self::canonicalPath($entity) : null;
        }

        return null;
    }

    /**
     * Resolve a direct request for a redirect row's target path (the old
     * controller reverse lookup). Preserves bookmarked/crawled legacy target
     * URLs as a 301 to the canonical slug.
     */
    public static function findByRedirectTarget(string $type, string $requestPath): ?Model
    {
        return self::entityFromRedirectTarget($type, '/'.ltrim($requestPath, '/'));
    }

    /**
     * Normalise a redirect target to the entity's canonical slug.
     *
     * Legacy redirect rows target old slug forms (and sometimes numeric ids).
     * Returning the canonical path keeps every legacy URL a single hop.
     * Unknown targets are returned unchanged.
     */
    public static function normalizeTargetPath(string $targetPath): string
    {
        $targetPath = '/'.ltrim($targetPath, '/');

        foreach (self::TYPES as $type => $config) {
            foreach ($config['prefixes'] as $prefix) {
                if (! str_starts_with($targetPath, $prefix)) {
                    continue;
                }

                $segment = rawurldecode(substr($targetPath, strlen($prefix)));

                if ($segment === '' || str_contains($segment, '/')) {
                    return $targetPath;
                }

                $entity = self::findBySlug($type, $segment);

                if ($entity === null) {
                    $id = self::legacyId($segment);

                    if ($id !== null) {
                        $entity = $config['model']::query()
                            ->where($config['key'], $id)
                            ->where('status', 1)
                            ->first();
                    }
                }

                if ($entity === null) {
                    // Old redirect rows whose target is itself a non-canonical
                    // slug: resolve the source entity id of that redirect row.
                    $entity = self::entityFromRedirectTarget($type, $targetPath);
                }

                if ($entity === null) {
                    $entity = self::findByLegacyAlias($type, $segment);
                }

                return $entity ? (self::canonicalPath($entity) ?? $targetPath) : $targetPath;
            }
        }

        return $targetPath;
    }

    /**
     * Build the one canonical slug for an entity that does not have one yet.
     *
     * Deterministic: base title slug, then the entity's existing url_alias,
     * then numeric suffixes in entity order. Used by the migration backfill,
     * the cms:backfill-slugs command and the description model events.
     */
    public static function ensureSlugForEntity(string $type, int|string $entityId, ?string $name = null, bool $dryRun = false): ?string
    {
        $config = self::config($type);
        $entity = DB::table($config['table'])->where($config['key'], $entityId)->first();

        if ($entity === null) {
            return null;
        }

        $current = trim((string) ($entity->slug ?? ''));

        if ($current !== '') {
            return $current;
        }

        if ($name === null) {
            $description = DB::table($config['description_table'])
                ->where($config['key'], $entityId)
                ->orderByRaw('CASE WHEN language_id = 1 THEN 0 ELSE 1 END')
                ->orderBy('language_id')
                ->first(['name']);

            $name = $description->name ?? null;
        }

        $base = self::baseSlug($name, $config['prefix'], $entityId);
        $slug = self::uniqueSlug($type, $base, $entityId);

        // If the base title slug is already claimed, prefer an existing legacy
        // alias for this entity (it is already public and indexed).
        if ($slug !== $base) {
            $alias = self::firstUsableAlias($type, $entityId);

            if ($alias !== null && ! self::slugExists($type, $alias, $entityId)) {
                $slug = $alias;
            }
        }

        if (! $dryRun) {
            DB::table($config['table'])
                ->where($config['key'], $entityId)
                ->update(['slug' => $slug]);

            // The sitemap and internal links are cached by B-09; a slug change
            // must invalidate the content bucket even when the write is a
            // query-builder update with no Eloquent event.
            self::flushContent();
        }

        return $slug;
    }

    /**
     * Ensure the parent entity has a slug when one of its descriptions is
     * created. The slug is never regenerated on rename: the canonical URL must
     * stay stable.
     */
    public static function ensureSlugFromDescription(string $type, Model $description): void
    {
        $config = self::config($type);
        $entityId = $description->getAttribute($config['key']);

        if ($entityId === null) {
            return;
        }

        $exists = DB::table($config['table'])
            ->where($config['key'], $entityId)
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->exists();

        if ($exists) {
            return;
        }

        $base = self::baseSlug((string) $description->getAttribute('name'), $config['prefix'], $entityId);
        $slug = self::uniqueSlug($type, $base, (int) $entityId);

        try {
            DB::table($config['table'])->where($config['key'], $entityId)->update(['slug' => $slug]);
            self::flushContent();
        } catch (QueryException $exception) {
            // Concurrent creator won the unique index race: make the suffix
            // deterministic from the entity id instead of failing the save.
            DB::table($config['table'])
                ->where($config['key'], $entityId)
                ->update(['slug' => self::truncate($base).'-'.$entityId]);
            self::flushContent();
        }
    }

    /**
     * Backfill every entity type. Idempotent: rows that already have a slug
     * are kept, so re-running cannot rewrite a live canonical URL.
     *
     * @return array<string, array{filled:int, collisions:int, alias:int, kept:int}>
     */
    public static function backfill(?string $onlyType = null, bool $dryRun = false): array
    {
        $stats = [];

        foreach (self::TYPES as $type => $config) {
            if ($onlyType !== null && $onlyType !== $type) {
                continue;
            }

            if (! Schema::hasTable($config['table']) || ! Schema::hasColumn($config['table'], 'slug')) {
                continue;
            }

            $entities = DB::table($config['table'])
                ->orderBy($config['key'])
                ->get([$config['key'], 'slug']);

            $used = [];
            foreach ($entities as $entity) {
                $slug = trim((string) ($entity->slug ?? ''));
                if ($slug !== '') {
                    $used[$slug] = true;
                }
            }

            $names = DB::table($config['description_table'])
                ->orderBy($config['key'])
                ->orderByRaw('CASE WHEN language_id = 1 THEN 0 ELSE 1 END')
                ->orderBy('language_id')
                ->get([$config['key'], 'language_id', 'name'])
                ->groupBy($config['key'])
                ->map(static fn ($rows) => (string) ($rows->first()->name ?? ''));

            $aliases = self::aliasesByEntity($type);

            $filled = 0;
            $collisions = 0;
            $aliasUsed = 0;
            $kept = 0;

            if (! $dryRun) {
                DB::beginTransaction();
            }

            try {
                foreach ($entities as $entity) {
                    $entityId = $entity->{$config['key']};
                    $current = trim((string) ($entity->slug ?? ''));

                    if ($current !== '') {
                        $kept++;

                        continue;
                    }

                    $base = self::baseSlug($names[$entityId] ?? null, $config['prefix'], $entityId);
                    $candidate = $base;

                    if (isset($used[$candidate])) {
                        $collisions++;
                        $candidate = null;

                        foreach ($aliases[$entityId] ?? [] as $alias) {
                            if (! isset($used[$alias]) && self::isUrlSafeAlias($alias)) {
                                $candidate = $alias;
                                $aliasUsed++;
                                break;
                            }
                        }

                        if ($candidate === null) {
                            $candidate = self::suffixed($base, $used, $entityId);
                        }
                    }

                    $used[$candidate] = true;

                    if (! $dryRun) {
                        DB::table($config['table'])
                            ->where($config['key'], $entityId)
                            ->update(['slug' => $candidate]);
                    }

                    $filled++;
                }

                if (! $dryRun) {
                    DB::commit();
                }
            } catch (\Throwable $exception) {
                if (! $dryRun) {
                    DB::rollBack();
                }

                throw $exception;
            }

            $stats[$type] = [
                'filled' => $filled,
                'collisions' => $collisions,
                'alias' => $aliasUsed,
                'kept' => $kept,
            ];

            if (! $dryRun && $filled > 0) {
                self::flushContent();
            }
        }

        return $stats;
    }

    /**
     * Fill empty category slugs used by the listing filters.
     *
     * Categories have always carried their own slug column instead of a
     * url_alias row. This is the same deterministic sequence the old admin
     * batch used (base, then -1, -2 ...), but the claimed set is loaded once
     * instead of issuing an exists query per suffix per category.
     *
     * @return int Number of categories that received a slug.
     */
    public static function backfillCategories(bool $dryRun = false): int
    {
        if (! Schema::hasTable('category')
            || ! Schema::hasTable('category_description')
            || ! Schema::hasColumn('category', 'slug')) {
            return 0;
        }

        $used = [];

        foreach (DB::table('category')->whereNotNull('slug')->where('slug', '!=', '')->get(['slug']) as $row) {
            $used[(string) $row->slug] = true;
        }

        $names = DB::table('category_description')
            ->where('language_id', 1)
            ->orderBy('category_id')
            ->pluck('name', 'category_id');

        $filled = 0;

        foreach (DB::table('category')->orderBy('category_id')->get(['category_id', 'slug']) as $category) {
            if (trim((string) ($category->slug ?? '')) !== '') {
                continue;
            }

            $entityId = $category->category_id;
            $base = Str::slug($names[$entityId] ?? '');

            if ($base === '') {
                $base = 'danh-muc-'.$entityId;
            }

            $slug = $base;
            $counter = 1;

            while (isset($used[$slug])) {
                $slug = $base.'-'.$counter;
                $counter++;
            }

            $used[$slug] = true;

            if (! $dryRun) {
                DB::table('category')->where('category_id', $entityId)->update(['slug' => $slug]);
            }

            $filled++;
        }

        if (! $dryRun && $filled > 0) {
            self::flushContent();
        }

        return $filled;
    }

    public static function uniqueSlug(string $type, string $base, int|string|null $ignoreEntityId = null): string
    {
        $base = self::truncate($base !== '' ? $base : self::config($type)['prefix'].'-'.($ignoreEntityId ?? 'item'));

        if (! self::slugExists($type, $base, $ignoreEntityId)) {
            return $base;
        }

        for ($suffix = 2; $suffix <= 9999; $suffix++) {
            $candidate = self::truncate($base, strlen('-'.$suffix)).'-'.$suffix;

            if (! self::slugExists($type, $candidate, $ignoreEntityId)) {
                return $candidate;
            }
        }

        return self::truncate($base, 170).'-'.substr(bin2hex(random_bytes(8)), 0, 16);
    }

    public static function typeOf(Model $entity): ?string
    {
        foreach (self::TYPES as $type => $config) {
            if ($entity instanceof $config['model']) {
                return $type;
            }
        }

        return null;
    }

    public static function descriptionModels(): array
    {
        return array_map(
            static fn (array $config) => $config['description'],
            self::TYPES
        );
    }

    /**
     * A cache flush must not fail a schema migration or a content save when
     * the cache store is unavailable during maintenance. The content bucket is
     * also cleared by the deployment cache step, and B-09 TTLs bound staleness.
     */
    private static function flushContent(): void
    {
        try {
            PublicCache::flushContent();
        } catch (\Throwable $exception) {
            // Intentionally ignored; the cache is an optimisation, not data.
        }
    }

    private static function slugExists(string $type, string $slug, int|string|null $ignoreEntityId): bool
    {
        $config = self::config($type);

        $query = DB::table($config['table'])->where('slug', $slug);

        if ($ignoreEntityId !== null) {
            $query->where($config['key'], '!=', $ignoreEntityId);
        }

        return $query->exists();
    }

    private static function entityFromRedirectTarget(string $type, string $targetPath): ?Model
    {
        if (! Schema::hasTable('redirects')) {
            return null;
        }

        $redirect = DB::table('redirects')
            ->where('target_path', $targetPath)
            ->where('is_active', true)
            ->orderBy('id')
            ->first(['source_path']);

        if ($redirect === null) {
            return null;
        }

        $config = self::config($type);
        $id = self::entityIdFromQuery($type, (string) $redirect->source_path);

        if ($id === null) {
            foreach ($config['prefixes'] as $prefix) {
                if (preg_match('#'.preg_quote($prefix, '#').'(\d+)#', (string) $redirect->source_path, $matches)) {
                    $id = (int) $matches[1];
                    break;
                }
            }
        }

        if ($id === null) {
            return null;
        }

        /** @var Model|null $entity */
        $entity = $config['model']::query()
            ->where($config['key'], $id)
            ->where('status', 1)
            ->first();

        return $entity;
    }

    private static function aliasesByEntity(string $type): array
    {
        if (! Schema::hasTable('url_alias_description')) {
            return [];
        }

        $config = self::config($type);
        $rows = DB::table('url_alias_description')
            ->where('query', 'like', $config['alias_key'].'=%')
            ->orderBy('url_alias_id')
            ->get(['query', 'link_than_thien']);

        $map = [];

        foreach ($rows as $row) {
            $id = self::entityIdFromQuery($type, (string) $row->query);

            if ($id !== null) {
                $map[$id][] = (string) $row->link_than_thien;
            }
        }

        return $map;
    }

    private static function firstUsableAlias(string $type, int|string $entityId): ?string
    {
        foreach (self::aliasesByEntity($type)[$entityId] ?? [] as $alias) {
            if (self::isUrlSafeAlias($alias)) {
                return $alias;
            }
        }

        return null;
    }

    private static function isUrlSafeAlias(string $alias): bool
    {
        return $alias !== ''
            && strlen($alias) <= self::MAX_SLUG_LENGTH
            && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $alias) === 1;
    }

    private static function baseSlug(?string $name, string $fallbackPrefix, int|string $entityId): string
    {
        $slug = Str::slug((string) $name);

        if ($slug === '' || ctype_digit($slug)) {
            $slug = $fallbackPrefix.'-'.$entityId;
        }

        return self::truncate($slug);
    }

    private static function suffixed(string $base, array $used, int|string $entityId): string
    {
        for ($suffix = 2; $suffix <= 9999; $suffix++) {
            $candidate = self::truncate($base, strlen('-'.$suffix)).'-'.$suffix;

            if (! isset($used[$candidate])) {
                return $candidate;
            }
        }

        return self::truncate($base, 160).'-'.$entityId;
    }

    private static function truncate(string $value, ?int $reserve = null): string
    {
        $limit = self::MAX_SLUG_LENGTH - (int) $reserve;

        return strlen($value) > $limit ? rtrim(substr($value, 0, $limit), '-') : $value;
    }
}
