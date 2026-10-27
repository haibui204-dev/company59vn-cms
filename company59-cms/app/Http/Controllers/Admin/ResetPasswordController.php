<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    public function showResetForm(Request $request, string $token)
    {
        return view('admin.reset-password', [
            'token' => $token,
            'email' => $request->input('email'),
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email|max:100',
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'],
        ]);

        $status = Password::broker('users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password'             => Hash::make($password),
                    'remember_token'       => Str::random(60),
                    'must_change_password' => false,
                    // Changing the password already invalidates the stored
                    // password_hash; the version bump also blocks a session
                    // that somehow raced with the reset.
                    'session_version'      => ((int) ($user->session_version ?? 0)) + 1,
                ])->save();

                event(new PasswordReset($user));

                AuditLogService::log('password_reset', 'auth', (string) $user->user_id, [], $user);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('admin.login')->with('success', 'Mật khẩu đã được đặt lại. Vui lòng đăng nhập bằng mật khẩu mới.');
        }

        return back()->withErrors(['email' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.'])
            ->onlyInput('email');
    }
}
