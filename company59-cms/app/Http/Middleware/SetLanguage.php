<?php

namespace App\Http\Middleware;

use App\Services\LanguageService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;

class SetLanguage
{
    public function handle(Request $request, Closure $next)
    {
        // B-13: the path prefix is the authoritative locale for crawlable
        // pages. ?lang= remains a legacy switch and the session is only a
        // fallback for pages without a locale prefix.
        $pathLocale = $request->attributes->get('seo_locale');
        $routeLocale = $pathLocale ?: $request->route('locale');
        $languageId = null;

        if ($routeLocale === 'en') {
            // The /en tree is authoritative and does not write the session.
            $languageId = LanguageService::EN_ID;
        } elseif ($request->has('lang')) {
            // Legacy switch. It still works, but it is no longer the only
            // crawlable signal: /en is advertised in hreflang and the sitemap.
            $languageId = strtolower((string) $request->get('lang')) === 'en' ? LanguageService::EN_ID : LanguageService::VI_ID;
            Session::put('language_id', $languageId);
            Session::put('locale', LanguageService::isEnglish($languageId) ? 'en' : 'vi');
        } else {
            // Root URLs are Vietnamese by default. A legacy session choice is
            // still honoured for the visitor, while crawlers (no cookie) get
            // the Vietnamese canonical page.
            $languageId = LanguageService::isEnglish((int) Session::get('language_id', LanguageService::VI_ID))
                ? LanguageService::EN_ID
                : LanguageService::VI_ID;
        }

        LanguageService::setRequestLanguageId($languageId);
        App::setLocale(LanguageService::isEnglish($languageId) ? 'en' : 'vi');

        // The route parameter is required (for matching) but the Vietnamese
        // default is an empty string, so route() emits `/tin-tuc` and never
        // `/vi/tin-tuc`. The English tree emits the real `/en` prefix.
        URL::defaults(['locale' => LanguageService::isEnglish($languageId) ? 'en' : '']);

        /*
         * LocalizeRoutes rewrites /tin-tuc to /vi/tin-tuc before routing.
         * Restore the public URL for pagination links and redirect()->back()
         * so an internal prefix can never leak into HTML or a Location header.
         */
        $originalPath = $request->attributes->get('seo_original_path');
        if (is_string($originalPath) && $originalPath !== '') {
            $publicUrl = url(LanguageService::isEnglish($languageId)
                ? '/en'.($originalPath === '/' ? '' : $originalPath)
                : $originalPath);

            Paginator::currentPathResolver(static fn () => $publicUrl);

            if ($request->isMethod('GET')) {
                Session::put('_previous.url', $publicUrl);
            }
        }

        return $next($request);
    }
}
