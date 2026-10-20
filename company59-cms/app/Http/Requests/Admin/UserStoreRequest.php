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
            'password' => 'required|string|min:6',
            'fullname' => 'required|string|max:150',
            'email'    => 'nullable|email|max:100',
            'role'     => 'required|in:superadmin,admin,editor',
            'status'   => 'nullable',
        ];
    }
}
