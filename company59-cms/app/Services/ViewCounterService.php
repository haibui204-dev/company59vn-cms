<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Throttled view/redirect counters (B-09).
 *
 * A visitor is identified by IP + user agent + account. The first hit in the
 * configured window writes to the database; every other hit inside that window
 * is absorbed by the cache. Crawlers are ignored by default.
 */
class ViewCounterService
{
    public function incrementViewed(Model $model): void
    {
        if (! $this->shouldCount($model->getTable(), (string) $model->getKey())) {
            return;
        }

        // Query-builder increment: no model events, so a view cannot flush the
        // homepage/sitemap cache, and updated_at/lastmod does not churn.
        $model->getConnection()
            ->table($model->getTable())
            ->where($model->getKeyName(), $model->getKey())
            ->increment('viewed');

        $model->setAttribute('viewed', (int) $model->getAttribute('viewed') + 1);
    }

    /**
     * Return true when this visitor has not been counted in the current window.
     * The cache "add" is atomic for the supported stores.
     */
    public function shouldCount(string $scope, string $id): bool
    {
        if (! (bool) config('public_cache.counters.enabled', true)) {
            return false;
        }

        if ((bool) config('public_cache.counters.ignore_bots', true) && $this->isBot()) {
            return false;
        }

        $ttl = max(1, (int) config('public_cache.counters.throttle_seconds', 300));

        return Cache::add($this->key($scope, $id), 1, $ttl);
    }

    public function key(string $scope, string $id): string
    {
        return 'public_cache:counter:'.sha1($scope.'|'.$id.'|'.$this->visitorFingerprint());
    }

    private function visitorFingerprint(): string
    {
        $request = request();
        $account = auth()->check() ? (string) auth()->id() : 'guest';

        return sha1(
            (string) ($request?->ip() ?? 'cli')
            .'|'.(string) ($request?->userAgent() ?? '')
            .'|'.$account
        );
    }

    private function isBot(): bool
    {
        $userAgent = (string) (request()?->userAgent() ?? '');

        return $userAgent !== ''
            && preg_match('/bot|crawl|spider|slurp|bingpreview|headless|curl|wget/i', $userAgent) === 1;
    }
}
