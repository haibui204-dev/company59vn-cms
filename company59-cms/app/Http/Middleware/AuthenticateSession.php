<?php

namespace App\Http\Middleware;

use App\Support\AuthSession;
use Closure;
use Illuminate\Session\Middleware\AuthenticateSession as BaseAuthenticateSession;

/**
 * B-10 session invalidation.
 *
 * Extends Laravel's AuthenticateSession so it also compares a per-user
 * session_version. That lets an administrator revoke every session without
 * changing the account password (log-out-all, role change, disable, forced
 * reset). The parent middleware still provides Laravel's password-hash check,
 * so a password change or password reset invalidates stolen sessions.
 */
class AuthenticateSession extends BaseAuthenticateSession
{
    public function handle($request, Closure $next)
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        if (! $request->user()) {
            // A guest request may become authenticated inside the controller
            // (login or a successful MFA challenge); store the marker on the
            // response so the very next request already has it.
            return tap($next($request), function () use ($request) {
                if ($request->user()) {
                    $this->storePasswordHashInSession($request);
                }
            });
        }

        $key = AuthSession::versionKey($this->auth->getDefaultDriver());

        if ($request->session()->has($key)
            && (int) $request->session()->get($key) !== (int) ($request->user()->session_version ?? 0)) {
            $this->logout($request);
        }

        return parent::handle($request, $next);
    }

    protected function storePasswordHashInSession($request)
    {
        parent::storePasswordHashInSession($request);

        if ($request->user()) {
            $request->session()->put(
                AuthSession::versionKey($this->auth->getDefaultDriver()),
                (int) ($request->user()->session_version ?? 0)
            );
        }
    }

    /**
     * The default Laravel middleware redirects to a route named `login`,
     * which this application does not define. Send the user to the admin
     * login page instead of raising a RouteNotFoundException.
     */
    protected function redirectTo($request)
    {
        return route('admin.login');
    }
}
