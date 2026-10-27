<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProjectStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category_id'      => 'required|integer|exists:category,category_id',
            'image'            => 'required|string',
            'vi_name'          => 'required|string|max:255',
            'en_name'          => 'required|string|max:255',
            'investor'         => 'nullable|string|max:255',
            'location'         => 'nullable|string|max:255',
            'scale'            => 'nullable|string|max:255',
            'execution_time'   => 'nullable|string|max:255',
            'role'             => 'nullable|string|max:255',
            'vi_intro'         => 'nullable|string',
            'vi_description'   => 'nullable|string',
            'en_intro'         => 'nullable|string',
            'en_description'   => 'nullable|string',
            // B-13: owner-editable SEO fields (title <= 60, description <= 160
            // rendered; 200 stored so a long draft can still be edited).
            'image_og'              => 'nullable|string|max:255',
            'vi_meta_title'         => 'nullable|string|max:255',
            'vi_meta_description'   => 'nullable|string|max:500',
            'vi_meta_title_og'      => 'nullable|string|max:255',
            'vi_meta_description_og' => 'nullable|string|max:500',
            'en_meta_title'         => 'nullable|string|max:255',
            'en_meta_description'   => 'nullable|string|max:500',
            'en_meta_title_og'      => 'nullable|string|max:255',
            'en_meta_description_og' => 'nullable|string|max:500',
            'sort_order'       => 'nullable|integer',
            'gallery_images'   => 'nullable|array',
            'gallery_images.*' => 'nullable|string',
            // B-16: workflow flags. `status` 1 = published, 0 = draft;
            // `noibat` 1 = featured on the homepage.
            'status'           => 'nullable|boolean',
            'noibat'           => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn danh mục công trình xây dựng.',
            'category_id.exists'   => 'Danh mục công trình không tồn tại.',
            'image.required'       => 'Vui lòng tải lên ảnh đại diện công trình.',
            'vi_name.required'     => 'Vui lòng nhập tên công trình (Tiếng Việt).',
            'en_name.required'     => 'Vui lòng nhập tên công trình tiếng Anh (English Name) để đảm bảo tính song ngữ.',
        ];
    }
}
