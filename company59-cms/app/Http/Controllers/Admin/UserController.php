<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', User::class);
        $users = User::orderBy('user_id', 'asc')->get();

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
            'status'   => $request->has('status') ? 1 : 0,
        ]);

        Log::info('Admin user created', ['new_user_id' => $user->user_id, 'username' => $user->username]);

        return redirect()->back()->with('success', 'Tài khoản quản trị viên đã được tạo!');
    }

    public function destroy($id)
    {
        $targetUser = User::where('user_id', $id)->firstOrFail();
        $this->authorize('delete', $targetUser);

        $targetUser->delete();
        Log::info('Admin user deleted', ['deleted_user_id' => $id]);

        return redirect()->back()->with('success', 'Đã xóa tài khoản.');
    }
}
