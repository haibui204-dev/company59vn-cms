<?php

namespace App\Http\Middleware;

use App\Support\AdminPermissions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce the admin ability matrix before the controller runs.
 *
 * The ability is resolved from the route name (config/admin_permissions.php).
 * An unclassified route fails closed with 403; the route-inventory test
 * asserts that this cannot happen for a real admin route.
 */
class AdminAbility
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        $ability = AdminPermissions::abilityForRoute($request->route()?->getName());

        if ($ability === null) {
            abort(403, 'No authorization rule is defined for this admin route.');
        }

        if (! AdminPermissions::allows($user, $ability)) {
            abort(403);
        }

        return $next($request);
    }
}
