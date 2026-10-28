<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

/**
 * B-13 follow-up: the localized public tree is internally rewritten to `/vi/...`
 * before route matching. Laravel's StartSession stores that rewritten URL as the
 * session "previous" URL, so validation errors and back() links can target
 * `/vi/...` and accumulate prefixes. Store the public path instead.
 */
class LocalizedStartSession extends StartSession
{
    protected function storeCurrentUrl($request, $session)
    {
        $original = $request instanceof Request
            ? $request->attributes->get('seo_original_path')
            : null;

        if ($request->isMethod('GET') && is_string($original) && $original !== '') {
            $prefix = $request->route('locale') === 'en' ? '/en' : '';
            $path = $prefix.($original === '/' ? '' : $original);

            $session->setPreviousUrl(
                $request->getSchemeAndHttpHost().($path === '' ? '/' : $path)
            );

            return;
        }

        parent::storeCurrentUrl($request, $session);
    }
}
