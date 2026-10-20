<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'superadmin' || $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            '*' => 'nullable',
        ];
    }
}
