<?php

namespace App\Http\Middleware;

use App\Support\AuthSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * MFA gate for the admin panel.
 *
 * Enrolled users must present a challenge even if the policy flag is off.
 * While the flag is on, users who have not enrolled yet are sent to
 * first-login enrolment. The login controller normally performs the same
 * checks before creating the session; this catches pre-existing sessions and
 * missing verified markers.
 */
class RequireMfa
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! $user->requiresMfa()) {
            return $next($request);
        }

        if ($user->mfa_enabled_at === null) {
            // The policy flag is on but this account has never enrolled.
            // Force first-login enrolment instead of locking the account out.
            if ($request->routeIs(
                'admin.mfa.setup*',
                'admin.mfa.enable',
                'admin.mfa.recovery-codes*',
                'admin.change-password*'
            )) {
                return $next($request);
            }

            return redirect()->route('admin.mfa.setup')
                ->with('error', 'Tài khoản của bạn phải thiết lập xác thực hai lớp trước khi tiếp tục.');
        }

        if (! $user->hasMfaEnabled()) {
            // Fail closed when the encrypted secret cannot be read (for
            // example after an APP_KEY rotation). Only an admin MFA reset or
            // re-enrolment may restore access.
            Auth::logout();

            return redirect()->route('admin.login')
                ->with('error', 'Không thể xác thực hai lớp cho tài khoản này. Vui lòng liên hệ quản trị viên tối cao.');
        }

        if ((int) $request->session()->get(AuthSession::MFA_VERIFIED_ID) === (int) $user->user_id) {
            return $next($request);
        }

        Auth::logout();

        $request->session()->put([
            AuthSession::MFA_PENDING_ID => $user->user_id,
            AuthSession::MFA_PENDING_AT => now()->timestamp,
            AuthSession::MFA_REMEMBER  => false,
        ]);

        return redirect()
            ->route('admin.mfa.challenge')
            ->with('info', 'Vui lòng xác thực mã MFA để tiếp tục.');
    }
}
