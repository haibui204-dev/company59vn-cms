<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class NewsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category_id'    => 'nullable|integer|exists:category,category_id',
            'image'            => 'nullable|string',
            'gallery_images'   => 'nullable|array',
            'gallery_images.*' => 'nullable|string',
            'vi_name'          => 'required|string|max:255',
            'en_name'        => 'required|string|max:255',
            'vi_intro'       => 'nullable|string',
            'vi_description' => 'nullable|string',
            'en_intro'       => 'nullable|string',
            'en_description' => 'nullable|string',
            // B-13: absent keys are preserved by NewsService::updateNews.
            'image_og'              => 'nullable|string|max:255',
            'vi_meta_title'         => 'nullable|string|max:255',
            'vi_meta_description'   => 'nullable|string|max:500',
            'vi_meta_title_og'      => 'nullable|string|max:255',
            'vi_meta_description_og' => 'nullable|string|max:500',
            'en_meta_title'         => 'nullable|string|max:255',
            'en_meta_description'   => 'nullable|string|max:500',
            'en_meta_title_og'      => 'nullable|string|max:255',
            'en_meta_description_og' => 'nullable|string|max:500',
            'sort_order'     => 'nullable|integer',
            // B-16: absent keys are preserved by NewsService::updateNews, so
            // a partial API update cannot unpublish or un-hot an article.
            'status'         => 'nullable|boolean',
            'tinhot'         => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists'   => 'Danh mục tin tức không tồn tại.',
            'vi_name.required'     => 'Vui lòng nhập tiêu đề bài viết (Tiếng Việt).',
            'en_name.required'     => 'Vui lòng nhập tiêu đề bài viết tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ];
    }
}
