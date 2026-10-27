<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CareerApplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'recruitment_id' => 'required|integer|exists:recruitment,recruitment_id',
            'fullname'       => 'required|string|max:150',
            'email'          => 'required|email|max:100',
            'phone'          => 'required|string|max:50',
            'cover_letter'   => 'nullable|string|max:2000',
            'cv_file'        => 'required|file|mimes:pdf|max:10240',
        ];

        // B-14: consent is mandatory on the public form (privacy_notice=1);
        // legacy API clients remain accepted until OD-13 approves the
        // migration. consent_at/consent_version are recorded when present.
        $rules['consent'] = $this->boolean('privacy_notice')
            ? 'required|accepted'
            : 'nullable';

        return $rules;
    }

    public function messages(): array
    {
        return [
            'recruitment_id.required' => 'Vui lòng chọn vị trí tuyển dụng ứng tuyển.',
            'recruitment_id.exists'   => 'Vị trí tuyển dụng không tồn tại trên hệ thống.',
            'fullname.required'       => 'Vui lòng nhập họ và tên của bạn.',
            'email.required'          => 'Vui lòng nhập địa chỉ email liên hệ.',
            'email.email'             => 'Email không đúng định dạng.',
            'phone.required'          => 'Vui lòng nhập số điện thoại liên hệ.',
            'cv_file.required'        => 'Vui lòng đính kèm tệp CV ứng tuyển.',
            'cv_file.mimes'           => 'Tệp đính kèm phải có định dạng PDF.',
            'cv_file.max'             => 'Dung lượng tệp CV không được vượt quá 10MB.',
        ];
    }
}
