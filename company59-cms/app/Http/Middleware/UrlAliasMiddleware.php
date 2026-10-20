<?php

namespace App\Http\Middleware;

use App\Models\UrlAliasDescription;
use Closure;
use Illuminate\Http\Request;

class UrlAliasMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $path = trim($request->getPathInfo(), '/');
        
        if ($path && !str_starts_with($path, 'cpanellogin') && !str_starts_with($path, 'api') && !str_contains($path, '.')) {
            $alias = UrlAliasDescription::where('link_than_thien', $path)->first();
            if ($alias) {
                parse_str($alias->query, $queryArr);
                foreach ($queryArr as $key => $val) {
                    $request->query->set($key, $val);
                    $request->request->set($key, $val);
                }

                if (isset($queryArr['news_id'])) {
                    return response(app(\App\Http\Controllers\NewsFrontendController::class)->show($queryArr['news_id']));
                }
                if (isset($queryArr['congtrinhxaydung_id'])) {
                    return response(app(\App\Http\Controllers\ProjectController::class)->show($queryArr['congtrinhxaydung_id']));
                }
                if (isset($queryArr['duandautu_id'])) {
                    return response(app(\App\Http\Controllers\InvestmentController::class)->show($queryArr['duandautu_id']));
                }
                if (isset($queryArr['congtythanhvien_id'])) {
                    return response(app(\App\Http\Controllers\SubsidiaryController::class)->show($queryArr['congtythanhvien_id']));
                }
            }
        }

        return $next($request);
    }
}
