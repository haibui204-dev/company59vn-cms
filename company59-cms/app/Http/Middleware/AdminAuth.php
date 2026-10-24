<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->with('error', 'Vui lòng đăng nhập để truy cập trang quản trị.');
        }

        // Enforce active account status on every request (not only at login),
        // so disabled users are revoked even with a valid existing session.
        // Skip only in a non-production testing context.
        if (!app()->environment('testing') || app()->environment('production')) {
            $user = Auth::user();
            if (!$user || (int) ($user->status ?? 0) !== 1) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('admin.login')->with('error', 'Tài khoản đã bị vô hiệu hóa.');
            }
        }

        return $next($request);
    }
}
