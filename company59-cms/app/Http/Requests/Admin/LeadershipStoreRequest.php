<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class LeadershipStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'avatar'           => 'required|string',
            'leadership_group' => 'nullable|string|in:board,department_heads',
            'vi_name'          => 'required|string|max:255',
            'vi_role'          => 'required|string|max:255',
            'en_name'          => 'required|string|max:255',
            'en_role'          => 'required|string|max:255',
            'military_rank'    => 'nullable|string|max:255',
            'projects_count'   => 'nullable|integer',
            'experience_years' => 'nullable|integer',
            'awards_count'     => 'nullable|integer',
            'vi_bio'           => 'nullable|string',
            'en_bio'           => 'nullable|string',
            'sort_order'       => 'nullable|integer',
            'status'           => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.required'  => 'Vui lòng tải lên ảnh đại diện lãnh đạo.',
            'vi_name.required' => 'Vui lòng nhập họ tên lãnh đạo (Tiếng Việt).',
            'vi_role.required' => 'Vui lòng nhập chức vụ lãnh đạo (Tiếng Việt).',
            'en_name.required' => 'Vui lòng nhập họ tên lãnh đạo tiếng Anh (English Name) để đảm bảo tính song ngữ.',
            'en_role.required' => 'Vui lòng nhập chức vụ lãnh đạo tiếng Anh (English Role / Title) để đảm bảo tính song ngữ.',
        ];
    }
}
