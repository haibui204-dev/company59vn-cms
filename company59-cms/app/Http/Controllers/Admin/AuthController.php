<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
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

            return back()->withErrors([
                'username' => "Tài khoản tạm thời bị khóa do nhập sai nhiều lần. Vui lòng thử lại sau {$seconds} giây.",
            ])->onlyInput('username');
        }

        // 1. Attempt standard Bcrypt authentication
        if (Auth::attempt(['username' => $credentials['username'], 'password' => $credentials['password'], 'status' => 1], $request->filled('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user = Auth::user();
            $user->update(['last_login' => now()]);

            Log::info('Admin user logged in successfully', [
                'user_id'  => $user->user_id,
                'username' => $user->username,
                'role'     => $user->role,
                'ip'       => $request->ip(),
            ]);

            return redirect()->route('admin.dashboard')->with('success', 'Đăng nhập thành công! Chào mừng ' . $user->fullname);
        }

        // 2. Fallback: Transparent legacy hash migration (MD5 / SHA1 to Bcrypt)
        // Requires an explicit dated window. After the window, legacy users must
        // use the password-reset flow instead of transparent lazy migration.
        $legacyUser = User::where('username', $credentials['username'])->where('status', 1)->first();
        if ($legacyUser && $this->hasLegacyHash((string) $legacyUser->password)) {
            $inputPassword = $credentials['password'];
            $isLegacyMatch = hash_equals(strtolower((string) $legacyUser->password), md5($inputPassword))
                || hash_equals(strtolower((string) $legacyUser->password), sha1($inputPassword));

            if ($isLegacyMatch && !$this->legacyMigrationActive()) {
                Log::warning('Legacy hash login blocked after migration window', [
                    'user_id'  => $legacyUser->user_id,
                    'username' => $legacyUser->username,
                ]);
                RateLimiter::hit($throttleKey, 60);

                return back()->withErrors([
                    'username' => 'Mật khẩu của tài khoản này đã hết thời hạn nâng cấp. Vui lòng sử dụng chức năng quên mật khẩu để đặt lại.',
                ])->onlyInput('username');
            }

            if ($isLegacyMatch) {
                // Upgrade legacy weak hash to Bcrypt during the approved window.
                $legacyUser->update([
                    'password'   => Hash::make($inputPassword),
                    'last_login' => now(),
                ]);

                Auth::login($legacyUser, $request->filled('remember'));
                RateLimiter::clear($throttleKey);
                $request->session()->regenerate();

                Log::info('Legacy password upgraded to Bcrypt and authenticated', [
                    'user_id'  => $legacyUser->user_id,
                    'username' => $legacyUser->username,
                ]);

                return redirect()->route('admin.dashboard')->with('success', 'Đăng nhập thành công và nâng cấp bảo mật tài khoản!');
            }
        }

        // Failed attempt
        RateLimiter::hit($throttleKey, 60);

        Log::warning('Failed admin login attempt', [
            'username' => $credentials['username'],
            'ip'       => $request->ip(),
            'attempts' => RateLimiter::attempts($throttleKey),
        ]);

        return back()->withErrors([
            'username' => 'Tên đăng nhập hoặc mật khẩu không chính xác.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            Log::info('Admin user logged out', [
                'user_id'  => $user->user_id,
                'username' => $user->username,
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('info', 'Bạn đã đăng xuất thành công.');
    }

    public function showChangePassword()
    {
        return view('admin.change-password');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => ['required', 'string', 'min:12', 'confirmed', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'],
        ]);

        $user = Auth::user();
        if (!$user || !Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        $user->update(['password' => Hash::make($request->input('password'))]);

        Log::info('Admin password changed', ['user_id' => $user->user_id, 'username' => $user->username]);

        return redirect()->route('admin.dashboard')->with('success', 'Đổi mật khẩu thành công.');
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
