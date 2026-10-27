<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = User::where('user_id', $this->route('id'))->first();

        return $target !== null && ($this->user()?->can('update', $target) ?? false);
    }

    public function rules(): array
    {
        $target = User::where('user_id', $this->route('id'))->first();

        return [
            'fullname' => 'required|string|max:150',
            'email'    => [
                'required',
                'email',
                'max:100',
                Rule::unique('user', 'email')->ignore($target?->user_id, 'user_id'),
            ],
            'role'   => 'required|in:superadmin,admin,editor',
            'status' => 'required|boolean',
        ];
    }
}
