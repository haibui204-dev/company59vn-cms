<?php

namespace App\Http\Middleware;

use App\Support\AuthSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Defence-in-depth challenge gate for users who have MFA enrolled.
 *
 * The login controller normally sends a password-verified user to the
 * challenge before creating an authenticated session. This middleware also
 * catches a session that was authenticated before MFA was enabled, or one
 * whose verified marker is missing.
 */
class RequireMfa
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! config('mfa.enabled', false) || ! $user->requiresMfa()) {
            return $next($request);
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
