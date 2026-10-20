<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLanguage
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->has('lang')) {
            $langCode = strtolower($request->get('lang'));
            if ($langCode === 'en') {
                Session::put('language_id', 2);
                Session::put('locale', 'en');
            } else {
                Session::put('language_id', 1);
                Session::put('locale', 'vi');
            }
        }

        $locale = Session::get('locale', 'vi');
        App::setLocale($locale);

        return $next($request);
    }
}
