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
        $legacyUser = User::where('username', $credentials['username'])->where('status', 1)->first();
        if ($legacyUser) {
            $inputPassword = $credentials['password'];
            $isLegacyMatch = ($legacyUser->password === md5($inputPassword)) ||
                             ($legacyUser->password === sha1($inputPassword));

            if ($isLegacyMatch) {
                // Seamlessly upgrade legacy weak hash to Bcrypt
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
}
