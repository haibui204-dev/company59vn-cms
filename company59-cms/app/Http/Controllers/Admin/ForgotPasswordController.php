<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('admin.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:100',
        ]);

        $email = (string) $validated['email'];
        $account = User::where('email', $email)->first();

        $status = 'unknown';

        try {
            $status = (string) Password::broker('users')->sendResetLink(['email' => $email]);
        } catch (\Throwable $e) {
            // A mail transport failure must not become an account-existence
            // oracle. Record the real error internally and return the same
            // generic response as for an unknown address.
            Log::error('Password reset email failed to send', [
                'email_hash' => hash('sha256', Str::lower($email)),
                'error'      => $e->getMessage(),
            ]);
        }

        Log::info('Password reset requested', [
            'email_hash'    => hash('sha256', Str::lower($email)),
            'account_found' => $account !== null,
            'status'        => $status,
            'ip'            => $request->ip(),
        ]);

        // Generic response for every well-formed address: never reveal
        // whether an account exists or whether the broker throttled it.
        return back()->with(
            'success',
            'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư.'
        );
    }
}
