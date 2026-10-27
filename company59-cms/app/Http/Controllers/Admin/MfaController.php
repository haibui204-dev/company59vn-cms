<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MfaService;
use App\Services\TotpService;
use App\Support\AuthSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class MfaController extends Controller
{
    public function __construct(
        private MfaService $mfa,
        private TotpService $totp
    ) {
    }

    public function challenge(Request $request)
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('admin.login')
                ->with('error', 'Phiên xác thực MFA đã hết hạn. Vui lòng đăng nhập lại.');
        }

        if (Auth::check() && (int) $request->session()->get(AuthSession::MFA_VERIFIED_ID) === (int) $user->user_id) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.mfa.challenge', [
            'username' => $user->username,
        ]);
    }

    public function verifyChallenge(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('admin.login')
                ->with('error', 'Phiên xác thực MFA đã hết hạn. Vui lòng đăng nhập lại.');
        }

        $method = $this->mfa->verifyCode($user, (string) $request->input('code'));

        if ($method === null) {
            Log::warning('MFA challenge failed', [
                'user_id'  => $user->user_id,
                'username' => $user->username,
                'ip'       => $request->ip(),
            ]);

            AuditLogService::log('mfa_failed', 'auth', (string) $user->user_id, [
                'method' => 'totp_or_recovery',
            ]);

            return back()->withErrors([
                'code' => 'Mã xác thực không đúng hoặc đã được sử dụng. Vui lòng thử lại.',
            ]);
        }

        $remember = (bool) $request->session()->get(AuthSession::MFA_REMEMBER, false);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put(AuthSession::MFA_VERIFIED_ID, $user->user_id);
        $request->session()->forget([
            AuthSession::MFA_PENDING_ID,
            AuthSession::MFA_PENDING_AT,
            AuthSession::MFA_REMEMBER,
        ]);

        $user->forceFill(['last_login' => now()])->save();

        AuditLogService::log('mfa_login', 'auth', (string) $user->user_id, [
            'method' => $method,
        ], $user);

        Log::info('Admin MFA challenge passed', [
            'user_id'  => $user->user_id,
            'username' => $user->username,
            'method'   => $method,
            'ip'       => $request->ip(),
        ]);

        if ($user->must_change_password) {
            return redirect()->route('admin.change-password')
                ->with('error', 'Quản trị viên đã yêu cầu đổi mật khẩu. Vui lòng đặt mật khẩu mới trước khi tiếp tục.');
        }

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Xác thực hai lớp thành công. Chào mừng ' . $user->fullname);
    }

    public function showSetup(Request $request)
    {
        $this->ensureAvailable();

        $user = $request->user();

        if ($user->hasMfaEnabled()) {
            return redirect()->route('admin.change-password')
                ->with('info', 'Tài khoản đã bật xác thực hai lớp.');
        }

        $secret = $request->session()->get(AuthSession::MFA_SETUP_SECRET);
        $uri = null;
        $formatted = null;

        if (is_string($secret) && $secret !== '') {
            $uri = $this->totp->provisioningUri(
                (string) config('mfa.issuer', 'Company 59 CMS'),
                (string) $user->username,
                $secret
            );
            $formatted = $this->mfa->formatSecret($secret);
        }

        return view('admin.mfa.setup', [
            'secret'    => $secret,
            'formatted' => $formatted,
            'uri'       => $uri,
        ]);
    }

    public function beginSetup(Request $request)
    {
        $this->ensureAvailable();

        $request->validate([
            'current_password' => 'required|string|max:255',
        ]);

        $user = $request->user();

        if ($user->hasMfaEnabled()) {
            return redirect()->route('admin.change-password')
                ->with('info', 'Tài khoản đã bật xác thực hai lớp.');
        }

        if (! Hash::check((string) $request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        $request->session()->put(AuthSession::MFA_SETUP_SECRET, $this->totp->generateSecret());

        return redirect()->route('admin.mfa.setup');
    }

    public function enable(Request $request)
    {
        $this->ensureAvailable();

        $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $user = $request->user();
        $secret = $request->session()->get(AuthSession::MFA_SETUP_SECRET);

        if (! is_string($secret) || $secret === '') {
            return redirect()->route('admin.mfa.setup')
                ->with('error', 'Chưa có khoá thiết lập. Vui lòng bắt đầu lại.');
        }

        if ($this->totp->verify($secret, (string) $request->input('code'), (int) config('mfa.window', 1)) === null) {
            return back()->withErrors(['code' => 'Mã xác thực không đúng. Vui lòng kiểm tra đồng hồ thiết bị và thử lại.']);
        }

        $codes = $this->mfa->enable($user, $secret);

        $request->session()->forget(AuthSession::MFA_SETUP_SECRET);
        $request->session()->put(AuthSession::MFA_VERIFIED_ID, $user->user_id);
        $request->session()->flash(AuthSession::RECOVERY_CODES_FLASH, $codes);

        AuditLogService::log('mfa_enabled', 'auth', (string) $user->user_id, [], $user);

        return redirect()->route('admin.mfa.recovery-codes')
            ->with('success', 'Đã bật xác thực hai lớp. Hãy lưu các mã khôi phục bên dưới.');
    }

    public function showRecoveryCodes(Request $request)
    {
        $codes = $request->session()->get(AuthSession::RECOVERY_CODES_FLASH);

        if (! is_array($codes) || $codes === []) {
            return redirect()->route('admin.change-password')
                ->with('info', 'Các mã khôi phục chỉ được hiển thị một lần ngay sau khi tạo.');
        }

        return view('admin.mfa.recovery-codes', ['codes' => $codes]);
    }

    public function disable(Request $request)
    {
        $this->ensureAvailable();

        $request->validate([
            'current_password' => 'required|string|max:255',
            'code'             => 'required|string|max:32',
        ]);

        $user = $request->user();

        if (! Hash::check((string) $request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        if ($this->mfa->verifyCode($user, (string) $request->input('code')) === null) {
            return back()->withErrors(['code' => 'Mã xác thực không đúng hoặc đã được sử dụng.']);
        }

        $this->mfa->disable($user);
        $request->session()->forget(AuthSession::MFA_VERIFIED_ID);

        // Disabling a second factor should also invalidate any other browser
        // that was holding an MFA-verified session.
        $user->revokeSessions();
        $request->session()->put(AuthSession::versionKey('web'), (int) $user->fresh()->session_version);

        AuditLogService::log('mfa_disabled', 'auth', (string) $user->user_id, [], $user);

        return redirect()->route('admin.change-password')
            ->with('success', 'Đã tắt xác thực hai lớp.');
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $this->ensureAvailable();

        $request->validate([
            'current_password' => 'required|string|max:255',
            'code'             => 'required|string|max:32',
        ]);

        $user = $request->user();

        if (! $user->hasMfaEnabled()) {
            return redirect()->route('admin.change-password')
                ->with('info', 'Xác thực hai lớp chưa được bật.');
        }

        if (! Hash::check((string) $request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        if ($this->mfa->verifyCode($user, (string) $request->input('code')) === null) {
            return back()->withErrors(['code' => 'Mã xác thực không đúng hoặc đã được sử dụng.']);
        }

        $codes = $this->mfa->regenerateRecoveryCodes($user);
        $request->session()->flash(AuthSession::RECOVERY_CODES_FLASH, $codes);

        AuditLogService::log('mfa_recovery_codes_regenerated', 'auth', (string) $user->user_id, [], $user);

        return redirect()->route('admin.mfa.recovery-codes')
            ->with('success', 'Đã tạo bộ mã khôi phục mới. Các mã cũ không còn hiệu lực.');
    }

    private function pendingUser(Request $request): ?User
    {
        if (! config('mfa.enabled', false)) {
            return null;
        }

        $userId = $request->session()->get(AuthSession::MFA_PENDING_ID);
        $startedAt = (int) $request->session()->get(AuthSession::MFA_PENDING_AT, 0);

        if (! $userId || $startedAt <= 0) {
            return null;
        }

        if (now()->timestamp - $startedAt > (int) config('mfa.challenge_ttl', 300)) {
            $request->session()->forget([
                AuthSession::MFA_PENDING_ID,
                AuthSession::MFA_PENDING_AT,
                AuthSession::MFA_REMEMBER,
            ]);

            return null;
        }

        $user = User::where('user_id', $userId)->where('status', 1)->first();

        if (! $user || ! $user->hasMfaEnabled()) {
            return null;
        }

        return $user;
    }

    private function ensureAvailable(): void
    {
        abort_unless((bool) config('mfa.enabled', false), 404);
    }
}
