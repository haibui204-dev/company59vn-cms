<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImageUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'image'  => 'required|file|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'module' => 'nullable|string|in:projects,news,common,slides,avatar,equipment',
        ];
    }
}
