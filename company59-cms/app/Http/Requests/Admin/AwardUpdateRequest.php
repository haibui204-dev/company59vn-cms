<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AwardUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title_vi'       => 'required|string|max:255',
            'title_en'       => 'required|string|max:255',
            'description_vi' => 'nullable|string',
            'description_en' => 'nullable|string',
            'awarding_body'  => 'nullable|string|max:255',
            'year_awarded'   => 'nullable|integer|min:1950|max:2100',
            'badge_image'    => 'nullable|string|max:255',
            'is_featured'    => 'nullable|boolean',
            'is_active'      => 'nullable|boolean',
            'sort_order'     => 'nullable|integer',
        ];
    }

    public function messages(): array
    {
        return [
            'title_vi.required' => 'Vui lòng nhập tên danh hiệu / huân chương (Tiếng Việt).',
            'title_en.required' => 'Vui lòng nhập tên danh hiệu / huân chương tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ];
    }
}
