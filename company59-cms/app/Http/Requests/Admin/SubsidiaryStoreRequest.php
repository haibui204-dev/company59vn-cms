<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SubsidiaryStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'logo'             => 'required|string',
            'vi_name'          => 'required|string|max:255',
            'en_name'          => 'required|string|max:255',
            'image'            => 'nullable|string',
            'region'           => 'nullable|string|max:255',
            'phone'            => 'nullable|string|max:255',
            'email'            => 'nullable|string|max:255',
            'website'          => ['nullable', 'string', 'max:255', 'regex:#^https?://#i'],
            'address'          => 'nullable|string|max:255',
            'established_year' => 'nullable|integer',
            'vi_intro'         => 'nullable|string',
            'en_intro'         => 'nullable|string',
            'vi_description'   => 'nullable|string',
            'en_description'   => 'nullable|string',
            'vi_key_projects'  => 'nullable|string',
            'en_key_projects'  => 'nullable|string',
            'sort_order'       => 'nullable|integer',
            'status'           => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'logo.required'    => 'Vui lòng tải lên logo đơn vị thành viên.',
            'vi_name.required' => 'Vui lòng nhập tên đơn vị thành viên (Tiếng Việt).',
            'en_name.required' => 'Vui lòng nhập tên đơn vị thành viên tiếng Anh (English Name) để đảm bảo tính song ngữ.',
        ];
    }
}
