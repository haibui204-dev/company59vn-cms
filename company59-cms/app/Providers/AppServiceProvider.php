<?php

namespace App\Providers;

use App\Contracts\VirusScannerDriver;
use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Models\Congtythanhvien;
use App\Models\Duandautu;
use App\Models\News;
use App\Models\Setting;
use App\Models\UrlAliasDescription;
use App\Routing\LocaleAwareUrlGenerator;
use App\Services\Uploads\ClamAvCommandScanner;
use App\Services\SlugService;
use App\Support\CspNonce;
use App\Support\PublicCache;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // B-13 follow-up: strip the empty locale default from route() output
        // (?locale=) at the URL generator, so internal links stay canonical.
        $this->registerLocaleAwareUrlGenerator();

        // One CSP nonce object per request (Octane-safe: the CspNonce
        // middleware regenerates the value at the start of every request).
        $this->app->singleton(CspNonce::class, static fn () => new CspNonce());

        // B-15: one variant locator per request so repeated card images share
        // the in-memory dimension/directory cache. `scoped` resets it between
        // requests under Octane; PHP-FPM has one request per process anyway.
        $this->app->scoped(\App\Services\Images\ImageVariantService::class);

        // Malware scanning hook (B-12). Disabled by default; the adapter is
        // resolved lazily so tests can bind a fake driver.
        $this->app->bind(VirusScannerDriver::class, static function (): ClamAvCommandScanner {
            $config = (array) config('uploads.av', []);

            return new ClamAvCommandScanner(
                (string) ($config['command'] ?? 'clamscan'),
                array_values((array) ($config['arguments'] ?? [])),
                (int) ($config['timeout'] ?? 30)
            );
        });

        // Global helpers (csp_nonce()). Loaded here rather than via a composer
        // "files" entry so the change does not need a dump-autoload step on
        // the deployment host.
        $helpers = app_path('Support/helpers.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }
    }

    /**
     * Rebind the URL generator after the framework registered it, preserving
     * the framework's request, route, session and key resolvers.
     */
    private function registerLocaleAwareUrlGenerator(): void
    {
        $this->app->singleton('url', function ($app) {
            $routes = $app['router']->getRoutes();
            $app->instance('routes', $routes);

            $url = new LocaleAwareUrlGenerator(
                $routes,
                $app->rebinding('request', static function ($app, $request) {
                    $app['url']->setRequest($request);
                }),
                $app['config']['app.asset_url']
            );

            $url->setSessionResolver(static fn () => $app['session'] ?? null);

            $url->setKeyResolver(static function () use ($app) {
                $config = $app->make('config');

                return [$config->get('app.key'), ...($config->get('app.previous_keys') ?? [])];
            });

            $app->rebinding('routes', static function ($app, $routes) {
                $app['url']->setRoutes($routes);
            });

            return $url;
        });

        Facade::clearResolvedInstance('url');
    }

    public function boot(): void
    {
        Paginator::defaultView('admin.components.pagination');
        Paginator::defaultSimpleView('admin.components.pagination-simple');

        /*
         * Password-reset and notification links must never inherit a forged
         * Host header. Force the root URL from APP_URL; TrustHosts rejects a
         * Host that is not in the configured allowlist.
         */
        $appUrl = config('app.url');
        if (is_string($appUrl) && $appUrl !== '') {
            URL::forceRootUrl($appUrl);
        }

        // B-13: public routes declare a required {locale} segment for matching;
        // the Vietnamese default is empty so route() emits the clean root URL
        // (`/tin-tuc`), while SetLanguage sets `en` inside the /en tree.
        URL::defaults(['locale' => '']);

        ResetPassword::createUrlUsing(function ($user, string $token) {
            return route('admin.password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        $this->registerPublicCacheInvalidation();
    }

    /**
     * B-09: invalidate public fragments when content or aliases change through
     * Eloquent. Query-builder mass writes are covered by the admin
     * FlushPublicCacheOnWrite middleware and the bulk services.
     */
    private function registerPublicCacheInvalidation(): void
    {
        $contentModels = [
            Congtrinhxaydung::class,
            News::class,
            Duandautu::class,
            Congtythanhvien::class,
            Category::class,
            Setting::class,
        ];

        foreach ($contentModels as $model) {
            $model::saved(static fn () => PublicCache::flushContent());
            $model::deleted(static fn () => PublicCache::flushContent());
        }

        UrlAliasDescription::saved(static fn () => PublicCache::flushAliases());
        UrlAliasDescription::deleted(static fn () => PublicCache::flushAliases());

        $this->registerSlugGeneration();
    }

    /**
     * B-08: when a description row is created, give its parent entity the
     * indexed canonical slug if it does not have one yet. The slug is never
     * regenerated on rename, so a live canonical URL stays stable.
     */
    private function registerSlugGeneration(): void
    {
        $descriptionTypes = [
            \App\Models\CongtrinhxaydungDescription::class => SlugService::PROJECT,
            \App\Models\NewsDescription::class => SlugService::NEWS,
            \App\Models\DuandautuDescription::class => SlugService::INVESTMENT,
            \App\Models\CongtythanhvienDescription::class => SlugService::SUBSIDIARY,
        ];

        foreach ($descriptionTypes as $model => $type) {
            $model::saved(static function ($description) use ($type) {
                SlugService::ensureSlugFromDescription($type, $description);
            });
        }
    }
}
