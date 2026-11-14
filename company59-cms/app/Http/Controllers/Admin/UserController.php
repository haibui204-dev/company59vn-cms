<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MfaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function __construct(private MfaService $mfa)
    {
    }

    public function index()
    {
        $this->authorize('viewAny', User::class);
        $users = User::orderBy('user_id', 'asc')->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function store(UserStoreRequest $request)
    {
        $user = User::create([
            'username' => $request->input('username'),
            'password' => Hash::make($request->input('password')),
            'email'    => $request->input('email'),
            'fullname' => $request->input('fullname'),
            'role'     => $request->input('role'),
            'status'   => (int) $request->input('status', 0) === 1 ? 1 : 0,
        ]);

        Log::info('Admin user created', ['new_user_id' => $user->user_id, 'username' => $user->username]);
        AuditLogService::log('user_created', 'users', (string) $user->user_id, [
            'username' => $user->username,
            'role'     => $user->role,
            'status'   => (int) $user->status,
        ]);

        return redirect()->back()->with('success', 'Tài khoản quản trị viên đã được tạo!');
    }

    public function edit($id)
    {
        $target = User::where('user_id', $id)->firstOrFail();
        $this->authorize('update', $target);

        return view('admin.users.edit', [
            'target'     => $target,
            'mfaEnabled' => (bool) config('mfa.enabled', false),
            'isSelf'     => (int) Auth::user()->user_id === (int) $target->user_id,
            'isLastSuperadmin' => $target->isLastSuperadmin(),
        ]);
    }

    public function update(UserUpdateRequest $request, $id)
    {
        $target = User::where('user_id', $id)->firstOrFail();
        $this->authorize('update', $target);

        $validated = $request->validated();
        $actor = Auth::user();
        $isSelf = (int) $actor->user_id === (int) $target->user_id;
        $oldRole = (string) $target->role;
        $oldStatus = (int) $target->status;
        $oldEmail = (string) $target->email;
        $oldFullname = (string) $target->fullname;
        $newRole = (string) $validated['role'];
        $newStatus = (int) $validated['status'];

        if ($isSelf && $newRole !== $oldRole) {
            return back()->withErrors(['role' => 'Bạn không thể tự thay đổi vai trò của mình.']);
        }

        if ($isSelf && $newStatus !== 1) {
            return back()->withErrors(['status' => 'Bạn không thể tự vô hiệu hóa tài khoản của mình.']);
        }

        if ($error = $this->lastSuperadminError($target, $newRole, $newStatus)) {
            return back()->withErrors(['role' => $error]);
        }

        $target->forceFill([
            'fullname' => $validated['fullname'],
            'email'    => $validated['email'],
            'role'     => $newRole,
            'status'   => $newStatus,
        ])->save();

        $changes = [];
        if ($oldRole !== $newRole) {
            $changes['role'] = ['from' => $oldRole, 'to' => $newRole];
        }
        if ($oldStatus !== $newStatus) {
            $changes['status'] = ['from' => $oldStatus, 'to' => $newStatus];
        }
        if ($oldEmail !== (string) $validated['email']) {
            $changes['email_changed'] = true;
        }
        if ($oldFullname !== (string) $validated['fullname']) {
            $changes['fullname_changed'] = true;
        }

        $roleOrStatusChanged = $oldRole !== $newRole || $oldStatus !== $newStatus;

        if ($roleOrStatusChanged) {
            // A role or status change must take effect immediately, including
            // for a browser that is already logged in.
            $target->revokeSessions();
        }

        AuditLogService::log('user_updated', 'users', (string) $target->user_id, [
            'username' => $target->username,
            'changes'  => $changes,
        ]);

        if ($oldRole !== $newRole) {
            AuditLogService::log('user_role_changed', 'users', (string) $target->user_id, [
                'from' => $oldRole,
                'to'   => $newRole,
            ]);
        }

        if ($oldStatus !== $newStatus) {
            AuditLogService::log($newStatus === 1 ? 'user_enabled' : 'user_disabled', 'users', (string) $target->user_id, [
                'from' => $oldStatus,
                'to'   => $newStatus,
            ]);
        }

        return redirect()->route('admin.users.index')->with('success', 'Đã cập nhật tài khoản.');
    }

    public function updateStatus(Request $request, $id)
    {
        $target = User::where('user_id', $id)->firstOrFail();
        $this->authorize('update', $target);

        $validated = $request->validate([
            'status' => 'required|boolean',
        ]);

        $newStatus = (int) $validated['status'];

        if ((int) Auth::user()->user_id === (int) $target->user_id && $newStatus !== 1) {
            return back()->withErrors(['status' => 'Bạn không thể tự vô hiệu hóa tài khoản của mình.']);
        }

        if ($error = $this->lastSuperadminError($target, (string) $target->role, $newStatus)) {
            return back()->withErrors(['status' => $error]);
        }

        if ((int) $target->status === $newStatus) {
            return back()->with('info', 'Trạng thái tài khoản không thay đổi.');
        }

        $target->forceFill(['status' => $newStatus])->save();
        $target->revokeSessions();

        AuditLogService::log(
            $newStatus === 1 ? 'user_enabled' : 'user_disabled',
            'users',
            (string) $target->user_id,
            ['username' => $target->username, 'status' => $newStatus]
        );

        return back()->with('success', $newStatus === 1 ? 'Đã kích hoạt tài khoản.' : 'Đã vô hiệu hóa tài khoản và thu hồi các phiên đăng nhập.');
    }

    public function forcePasswordReset($id)
    {
        $target = User::where('user_id', $id)->firstOrFail();
        $this->authorize('update', $target);

        if ((int) Auth::user()->user_id === (int) $target->user_id) {
            return back()->withErrors(['user' => 'Hãy dùng trang Đổi mật khẩu cho tài khoản của chính bạn.']);
        }

        if (blank($target->email)) {
            return back()->withErrors(['email' => 'Tài khoản không có email khôi phục. Hãy cập nhật email trước.']);
        }

        $target->forceFill(['must_change_password' => true])->save();
        $target->revokeSessions();

        $mailStatus = 'unknown';

        try {
            $mailStatus = (string) Password::broker('users')->sendResetLink(['email' => $target->email]);
        } catch (\Throwable $e) {
            Log::error('Forced password reset email failed', [
                'target_user_id' => $target->user_id,
                'error'          => $e->getMessage(),
            ]);
        }

        AuditLogService::log('user_force_password_reset', 'users', (string) $target->user_id, [
            'username'    => $target->username,
            'mail_status' => $mailStatus,
        ]);

        return back()->with('success', 'Đã bắt buộc đổi mật khẩu và gửi liên kết đặt lại (nếu email hợp lệ).');
    }

    public function logoutAllSessions(Request $request, $id)
    {
        $target = User::where('user_id', $id)->firstOrFail();
        $this->authorize('update', $target);

        $target->revokeSessions();

        AuditLogService::log('user_sessions_revoked', 'users', (string) $target->user_id, [
            'username' => $target->username,
        ]);

        if ((int) Auth::user()->user_id === (int) $target->user_id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->with('info', 'Đã đăng xuất khỏi tất cả thiết bị.');
        }

        return back()->with('success', 'Đã thu hồi toàn bộ phiên đăng nhập của tài khoản.');
    }

    public function resetMfa($id)
    {
        $target = User::where('user_id', $id)->firstOrFail();
        $this->authorize('update', $target);

        if ((int) Auth::user()->user_id === (int) $target->user_id) {
            return back()->withErrors(['user' => 'Hãy dùng trang Đổi mật khẩu để quản lý MFA của chính bạn.']);
        }

        if ($target->mfa_enabled_at === null && $target->mfaSecret() === null) {
            return back()->with('info', 'Tài khoản này chưa bật xác thực hai lớp.');
        }

        $this->mfa->disable($target);
        $target->revokeSessions();

        AuditLogService::log('user_mfa_reset', 'users', (string) $target->user_id, [
            'username' => $target->username,
        ]);

        return back()->with('success', 'Đã đặt lại MFA và thu hồi các phiên đăng nhập của tài khoản.');
    }

    public function destroy($id)
    {
        $targetUser = User::where('user_id', $id)->firstOrFail();
        $this->authorize('delete', $targetUser);

        AuditLogService::log('user_deleted', 'users', (string) $targetUser->user_id, [
            'username' => $targetUser->username,
            'role'     => $targetUser->role,
        ]);

        $targetUser->delete();
        Log::info('Admin user deleted', ['deleted_user_id' => $id]);

        return redirect()->back()->with('success', 'Đã xóa tài khoản.');
    }

    /**
     * Null when the change is safe; an error message when it would remove the
     * only superadmin row in the database.
     */
    private function lastSuperadminError(User $target, string $newRole, int $newStatus): ?string
    {
        if ((string) $target->role !== 'superadmin') {
            return null;
        }

        $stillActiveSuperadmin = $newRole === 'superadmin' && $newStatus === 1;

        if ($stillActiveSuperadmin) {
            return null;
        }

        if (! $target->isLastSuperadmin() && ! $target->isLastActiveSuperadmin()) {
            return null;
        }

        return 'Không thể hạ quyền hoặc vô hiệu hóa quản trị viên tối cao cuối cùng.';
    }
}
