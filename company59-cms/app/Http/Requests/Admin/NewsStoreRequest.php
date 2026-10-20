<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class NewsStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category_id'    => 'required|integer|exists:category,category_id',
            'image'            => 'required|string',
            'gallery_images'   => 'nullable|array',
            'gallery_images.*' => 'nullable|string',
            'vi_name'          => 'required|string|max:255',
            'en_name'        => 'required|string|max:255',
            'vi_intro'       => 'nullable|string',
            'vi_description' => 'nullable|string',
            'en_intro'       => 'nullable|string',
            'en_description' => 'nullable|string',
            'sort_order'     => 'nullable|integer',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn danh mục tin tức.',
            'category_id.exists'   => 'Danh mục tin tức không tồn tại.',
            'image.required'       => 'Vui lòng tải lên ảnh đại diện bài viết.',
            'vi_name.required'     => 'Vui lòng nhập tiêu đề bài viết (Tiếng Việt).',
            'en_name.required'     => 'Vui lòng nhập tiêu đề bài viết tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ];
    }
}
