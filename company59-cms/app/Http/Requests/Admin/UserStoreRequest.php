<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UserStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'username' => 'required|string|min:3|max:64|unique:user,username',
            'password' => ['required', 'string', 'min:12', 'max:72', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'],
            'fullname' => 'required|string|max:150',
            'email'    => 'required|email|max:100|unique:user,email',
            'role'     => 'required|in:superadmin,admin,editor',
            'status'   => 'nullable|boolean',
        ];
    }
}
