<?php

namespace App\Http\Middleware;

use App\Support\AdminPermissions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminDestructive
{
    /**
     * Block destructive (DELETE) requests from non-privileged admin roles.
     *
     * The route-level AdminAbility middleware already maps admin.*.destroy to
     * content.delete; this method-level guard exists as defence in depth for
     * any route that reaches a DELETE handler without that route rule.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (strtoupper($request->method()) === 'DELETE') {
            if (! AdminPermissions::allows(Auth::user(), 'content.delete')) {
                abort(403);
            }
        }

        return $next($request);
    }
}
