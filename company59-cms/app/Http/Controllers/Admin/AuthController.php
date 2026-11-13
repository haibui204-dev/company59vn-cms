<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string|max:64',
            'password' => 'required|string|max:255',
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['username']) . '|' . $request->ip());

        // Check if locked out (5 attempts / 60s)
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            Log::warning('Admin login locked out due to excessive attempts', [
                'username' => $credentials['username'],
                'ip'       => $request->ip(),
                'lockout_seconds' => $seconds,
            ]);

            AuditLogService::log('login_locked', 'auth', null, [
                'attempted_username' => mb_substr($credentials['username'], 0, 64),
                'lockout_seconds'    => $seconds,
            ]);

            return back()->withErrors([
                'username' => "Tài khoản tạm thời bị khóa do nhập sai nhiều lần. Vui lòng thử lại sau {$seconds} giây.",
            ])->onlyInput('username');
        }

        $user = User::where('username', $credentials['username'])
            ->where('status', 1)
            ->first();

        $passwordMatches = false;

        if ($user && is_string($user->password) && Hash::check($credentials['password'], $user->password)) {
            $passwordMatches = true;

            // Upgrade hashes created at the old cost (10) on the next login.
            if (Hash::needsRehash($user->password)) {
                $user->forceFill(['password' => Hash::make($credentials['password'])])->save();
            }
        } elseif ($user && $this->hasLegacyHash((string) $user->password)) {
            // Transparent legacy hash migration (MD5 / SHA1 to Bcrypt).
            // Requires an explicit dated window. After the window, legacy users
            // must use the password-reset flow instead of lazy migration.
            $inputPassword = $credentials['password'];
            $isLegacyMatch = hash_equals(strtolower((string) $user->password), md5($inputPassword))
                || hash_equals(strtolower((string) $user->password), sha1($inputPassword));

            if ($isLegacyMatch && ! $this->legacyMigrationActive()) {
                Log::warning('Legacy hash login blocked after migration window', [
                    'user_id'  => $user->user_id,
                    'username' => $user->username,
                ]);
                RateLimiter::hit($throttleKey, 60);

                AuditLogService::log('login_legacy_blocked', 'auth', (string) $user->user_id, [
                    'reason' => 'legacy_hash_after_migration_window',
                ]);

                return back()->withErrors([
                    'username' => 'Mật khẩu của tài khoản này đã hết thời hạn nâng cấp. Vui lòng sử dụng chức năng quên mật khẩu để đặt lại.',
                ])->onlyInput('username');
            }

            if ($isLegacyMatch) {
                $user->forceFill(['password' => Hash::make($inputPassword)])->save();
                $passwordMatches = true;

                Log::info('Legacy password upgraded to Bcrypt', [
                    'user_id'  => $user->user_id,
                    'username' => $user->username,
                ]);
            }
        }

        if (! $passwordMatches) {
            RateLimiter::hit($throttleKey, 60);

            Log::warning('Failed admin login attempt', [
                'username' => $credentials['username'],
                'ip'       => $request->ip(),
                'attempts' => RateLimiter::attempts($throttleKey),
            ]);

            AuditLogService::log('login_failed', 'auth', null, [
                'attempted_username' => mb_substr($credentials['username'], 0, 64),
                'attempts'           => RateLimiter::attempts($throttleKey),
            ]);

            return back()->withErrors([
                'username' => 'Tên đăng nhập hoặc mật khẩu không chính xác.',
            ])->onlyInput('username');
        }

        RateLimiter::clear($throttleKey);

        return $this->completeLogin($request, $user, $request->filled('remember'));
    }

    /**
     * Finish a password-verified login, through the MFA challenge or forced
     * first-login enrolment when the policy requires it.
     */
    private function completeLogin(Request $request, User $user, bool $remember)
    {
        if ($user->requiresMfa() && $user->mfa_enabled_at !== null) {
            if (! $user->hasMfaEnabled()) {
                Log::error('MFA is required but the stored secret is unreadable', [
                    'user_id'  => $user->user_id,
                    'username' => $user->username,
                ]);

                return back()->withErrors([
                    'username' => 'Không thể xác thực hai lớp cho tài khoản này. Vui lòng liên hệ quản trị viên tối cao để đặt lại MFA.',
                ])->onlyInput('username');
            }

            Auth::logout();

            // A fresh session id is issued before the pending user id is
            // stored, so a fixated pre-login session cannot be reused.
            $request->session()->regenerate();
            $request->session()->put([
                \App\Support\AuthSession::MFA_PENDING_ID => $user->user_id,
                \App\Support\AuthSession::MFA_PENDING_AT => now()->timestamp,
                \App\Support\AuthSession::MFA_REMEMBER  => $remember,
            ]);

            Log::info('Admin password verified; MFA challenge required', [
                'user_id'  => $user->user_id,
                'username' => $user->username,
                'ip'       => $request->ip(),
            ]);

            return redirect()->route('admin.mfa.challenge');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login' => now()])->save();

        Log::info('Admin user logged in successfully', [
            'user_id'  => $user->user_id,
            'username' => $user->username,
            'role'     => $user->role,
            'ip'       => $request->ip(),
        ]);

        AuditLogService::log('login', 'auth', (string) $user->user_id, [
            'method' => 'password',
        ], $user);

        if ($user->requiresMfa() && $user->mfa_enabled_at === null) {
            return redirect()->route('admin.mfa.setup')
                ->with('error', 'Tài khoản của bạn phải thiết lập xác thực hai lớp trước khi tiếp tục.');
        }

        if ($user->must_change_password) {
            return redirect()->route('admin.change-password')
                ->with('error', 'Quản trị viên đã yêu cầu đổi mật khẩu. Vui lòng đặt mật khẩu mới trước khi tiếp tục.');
        }

        return redirect()->route('admin.dashboard')->with('success', 'Đăng nhập thành công! Chào mừng ' . $user->fullname);
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            Log::info('Admin user logged out', [
                'user_id'  => $user->user_id,
                'username' => $user->username,
            ]);

            AuditLogService::log('logout', 'auth', (string) $user->user_id, [], $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('info', 'Bạn đã đăng xuất thành công.');
    }

    public function showChangePassword()
    {
        $user = Auth::user();
        $mfaEnabled = (bool) ($user?->hasMfaEnabled() ?? false);
        $mfaAvailable = (bool) config('mfa.enabled', false);

        return view('admin.change-password', compact('user', 'mfaEnabled', 'mfaAvailable'));
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string|max:255',
            'password'         => ['required', 'string', 'min:12', 'max:72', 'confirmed', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'],
        ]);

        $user = Auth::user();
        if (!$user || !Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        $newPassword = $request->input('password');

        $user->forceFill([
            'password'             => Hash::make($newPassword),
            'must_change_password' => false,
            'remember_token'       => Str::random(60),
        ])->save();

        // Rehash once more through the guard so the recaller cookie is
        // refreshed and every other device's password_hash becomes stale.
        Auth::logoutOtherDevices($newPassword);
        $request->session()->regenerate();

        Log::info('Admin password changed', ['user_id' => $user->user_id, 'username' => $user->username]);
        AuditLogService::log('password_changed', 'auth', (string) $user->user_id, [], $user->fresh());

        return redirect()->route('admin.dashboard')->with('success', 'Đổi mật khẩu thành công. Các phiên đăng nhập khác đã bị đăng xuất.');
    }

    /**
     * Self-service "log out other devices": rehash the current password so
     * every other browser's stored password_hash no longer matches.
     */
    public function logoutOtherSessions(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string|max:255',
        ]);

        $user = Auth::user();
        if (! $user || !Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        Auth::logoutOtherDevices($validated['current_password']);
        $request->session()->regenerate();

        AuditLogService::log('logout_other_sessions', 'auth', (string) $user->user_id, [], $user->fresh());

        return back()->with('success', 'Đã đăng xuất khỏi tất cả thiết bị khác. Phiên hiện tại vẫn được giữ.');
    }

    private function legacyMigrationActive(): bool
    {
        if (!config('auth.legacy_hash_migration', false)) {
            return false;
        }

        $until = config('auth.legacy_hash_migration_until');
        if (blank($until)) {
            return false;
        }

        try {
            return now()->lte(\Carbon\Carbon::parse($until)->endOfDay());
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function hasLegacyHash(string $hash): bool
    {
        return (bool) preg_match('/^[a-f0-9]{32}$|^[a-f0-9]{40}$/i', $hash);
    }
}
