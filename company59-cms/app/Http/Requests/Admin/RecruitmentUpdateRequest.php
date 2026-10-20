<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RecruitmentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'vi_title'        => 'required|string|max:255',
            'en_title'        => 'required|string|max:255',
            'quantity'        => 'required|integer|min:1',
            'cate'            => 'nullable|integer',
            'image_og'        => 'nullable|string',
            'deadline'        => 'nullable|string|max:255',
            'salary_range'    => 'nullable|string|max:255',
            'work_location'   => 'nullable|string|max:255',
            'vi_department'   => 'nullable|string|max:255',
            'en_department'   => 'nullable|string|max:255',
            'vi_requirements' => 'nullable|string',
            'en_requirements' => 'nullable|string',
            'vi_benefits'     => 'nullable|string',
            'en_benefits'     => 'nullable|string',
            'vi_description'  => 'nullable|string',
            'en_description'  => 'nullable|string',
            'sort_order'      => 'nullable|integer',
            'status'          => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'vi_title.required' => 'Vui lòng nhập vị trí tuyển dụng (Tiếng Việt).',
            'en_title.required' => 'Vui lòng nhập vị trí tuyển dụng tiếng Anh (English Job Title) để đảm bảo tính song ngữ.',
            'quantity.required' => 'Vui lòng nhập số lượng cần tuyển.',
        ];
    }
}
