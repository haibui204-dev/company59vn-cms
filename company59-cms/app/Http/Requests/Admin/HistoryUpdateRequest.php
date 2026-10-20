<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HistoryUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'year'       => 'required|integer',
            'vi_title'   => 'required|string|max:255',
            'en_title'   => 'required|string|max:255',
            'image'      => 'nullable|string',
            'vi_summary' => 'nullable|string',
            'en_summary' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'status'     => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'year.required'     => 'Vui lòng nhập năm sự kiện lịch sử.',
            'vi_title.required' => 'Vui lòng nhập tiêu đề sự kiện tiếng Việt.',
            'en_title.required' => 'Vui lòng nhập tiêu đề sự kiện tiếng Anh (English Event Title) để đảm bảo tính song ngữ.',
        ];
    }
}
