<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Enforces the admin "force password reset" flag. The user may only reach
 * the change-password page, MFA self-service and logout until a new password
 * has been set.
 */
class ForcePasswordChange
{
    /**
     * @var array<int, string>
     */
    private array $allowedRoutes = [
        'admin.change-password',
        'admin.change-password.submit',
        'admin.logout',
        'admin.logout-other-sessions',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! (bool) ($user->must_change_password ?? false)) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if ($routeName !== null
            && (in_array($routeName, $this->allowedRoutes, true) || str_starts_with($routeName, 'admin.mfa.'))) {
            return $next($request);
        }

        return redirect()
            ->route('admin.change-password')
            ->with('error', 'Quản trị viên đã yêu cầu đổi mật khẩu. Vui lòng đặt mật khẩu mới trước khi tiếp tục.');
    }
}
