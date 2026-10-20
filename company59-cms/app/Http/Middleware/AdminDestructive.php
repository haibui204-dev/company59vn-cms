<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminDestructive
{
    /**
     * Block destructive (DELETE) requests from non-privileged admin roles.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (strtoupper($request->method()) === 'DELETE') {
            $role = Auth::user()?->role;
            if (!in_array($role, ['superadmin', 'admin'], true)) {
                abort(403);
            }
        }

        return $next($request);
    }
}
