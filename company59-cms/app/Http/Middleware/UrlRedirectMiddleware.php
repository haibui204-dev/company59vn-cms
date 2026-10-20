<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class UrlRedirectMiddleware
{
    /**
     * Handle incoming request and execute 301 permanent redirection for legacy URLs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = '/' . ltrim($request->path(), '/');

        // 1. Direct match in redirects table
        if (Schema::hasTable('redirects')) {
            $redirect = DB::table('redirects')
                ->where('source_path', $path)
                ->where('is_active', true)
                ->first();

            if ($redirect && $redirect->target_path !== $path) {
                DB::table('redirects')->where('id', $redirect->id)->increment('hit_count');
                return redirect($redirect->target_path, (int) $redirect->status_code);
            }
        }

        // 2. OpenCart legacy query string routes only when explicitly requested on root (?route=...)
        if ($request->path() === '/' && $request->query->has('route')) {
            $route = (string) $request->query->get('route');

            if (str_contains($route, 'congtrinhxaydung') && $request->query->has('congtrinhxaydung_id')) {
                $id = (int) $request->query->get('congtrinhxaydung_id');
                return redirect("/cong-trinh/{$id}", 301);
            }

            if (str_contains($route, 'news') && $request->query->has('news_id')) {
                $id = (int) $request->query->get('news_id');
                return redirect("/tin-tuc/{$id}", 301);
            }

            if ($route === 'common/home') {
                return redirect('/', 301);
            }
        }

        return $next($request);
    }
}
