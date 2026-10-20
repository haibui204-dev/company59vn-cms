<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VideoUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vi_title'   => 'required|string|max:255',
            'en_title'   => 'required|string|max:255',
            'video_url'  => 'required|string|max:500',
            'poster'     => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
            'status'     => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'vi_title.required'  => 'Vui lòng nhập tiêu đề video (Tiếng Việt).',
            'en_title.required'  => 'Vui lòng nhập tiêu đề video tiếng Anh (English Title).',
            'video_url.required' => 'Vui lòng nhập đường dẫn video YouTube hoặc tệp video.',
        ];
    }
}
