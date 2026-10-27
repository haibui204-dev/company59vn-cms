<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'fullname' => 'required|string|min:2|max:150',
            'email'    => 'required|email|max:100',
            'phone'    => 'nullable|string|max:50',
            'subject'  => 'nullable|string|max:255',
            'message'  => 'required|string|min:5|max:3000',
        ];

        // B-14: the public Blade form sets privacy_notice=1 and a required
        // consent checkbox. Legacy API clients that predate the notice are
        // still accepted (consent_at stays null) until OD-13 approves the
        // migration; the browser form itself can never submit without it.
        $rules['consent'] = $this->boolean('privacy_notice')
            ? 'required|accepted'
            : 'nullable';

        return $rules;
    }

    public function messages(): array
    {
        return [
            'fullname.required' => 'Vui lòng nhập họ và tên của bạn.',
            'email.required'    => 'Vui lòng nhập địa chỉ email.',
            'email.email'       => 'Địa chỉ email không đúng định dạng.',
            'message.required'  => 'Vui lòng nhập nội dung tin nhắn liên hệ.',
            'message.min'       => 'Nội dung tin nhắn phải có ít nhất 5 ký tự.',
        ];
    }
}
