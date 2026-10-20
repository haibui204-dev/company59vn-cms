<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CategoryUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'module_type'    => 'required|string|max:255',
            'vi_name'        => 'required|string|max:255',
            'en_name'        => 'nullable|string|max:255',
            'slug'           => 'nullable|string|max:255',
            'vi_description' => 'nullable|string',
            'en_description' => 'nullable|string',
            'sort_order'     => 'nullable|integer',
            'status'         => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'module_type.required' => 'Vui lòng chọn loại module cho danh mục.',
            'vi_name.required'     => 'Vui lòng nhập tên danh mục (Tiếng Việt).',
        ];
    }
}
