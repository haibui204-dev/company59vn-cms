<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HeroSlideStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'background_image'   => 'required|string',
            'vi_title'           => 'required|string|max:255',
            'en_title'           => 'required|string|max:255',
            'vi_desc'            => 'nullable|string',
            'en_desc'            => 'nullable|string',
            'vi_b1'              => 'nullable|string|max:100',
            'en_b1'              => 'nullable|string|max:100',
            'b1_icon'            => 'nullable|string|max:50',
            'vi_b2'              => 'nullable|string|max:100',
            'en_b2'              => 'nullable|string|max:100',
            'b2_icon'            => 'nullable|string|max:50',
            'vi_btn1'            => 'nullable|string|max:100',
            'en_btn1'            => 'nullable|string|max:100',
            'btn1_link'          => 'nullable|string|max:255',
            'btn1_icon'          => 'nullable|string|max:50',
            'vi_btn2'            => 'nullable|string|max:100',
            'en_btn2'            => 'nullable|string|max:100',
            'btn2_link'          => 'nullable|string|max:255',
            'sort_order'         => 'nullable|integer',
            'status'             => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'background_image.required' => 'Vui lòng chọn ảnh nền Hero Banner.',
            'vi_title.required'         => 'Vui lòng nhập tiêu đề slide (Tiếng Việt).',
            'en_title.required'         => 'Vui lòng nhập tiêu đề slide tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ];
    }
}
