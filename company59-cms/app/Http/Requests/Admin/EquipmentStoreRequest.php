<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class EquipmentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'image'              => 'required|string',
            'vi_name'            => 'required|string|max:255',
            'en_name'            => 'required|string|max:255',
            'category'           => 'required|string|max:255',
            'quantity'           => 'nullable|integer|min:1',
            'origin'             => 'nullable|string|max:255',
            'operational_status' => 'nullable|string|max:255',
            'vi_specs'           => 'nullable|string',
            'en_specs'           => 'nullable|string',
            'vi_description'     => 'nullable|string',
            'en_description'     => 'nullable|string',
            'sort_order'         => 'nullable|integer',
            'status'             => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'image.required'    => 'Vui lòng tải lên ảnh thiết bị / máy móc.',
            'vi_name.required'  => 'Vui lòng nhập tên thiết bị (Tiếng Việt).',
            'en_name.required'  => 'Vui lòng nhập tên thiết bị tiếng Anh (English Name) để đảm bảo tính song ngữ.',
            'category.required' => 'Vui lòng chọn phân loại thiết bị.',
        ];
    }
}
