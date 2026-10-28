<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingUpdateRequest extends FormRequest
{
    /**
     * Settings exposed by the cPanel settings form. Keeping this list explicit
     * rejects arbitrary key creation while still validating every known field.
     */
    private const ALLOWED_SETTINGS = [
        'config_logo',
        'config_logo_en',
        'config_logo_min',
        'config_logo_en_min',
        'config_slogan',
        'config_slogan_en',
        'config_address',
        'config_address_en',
        'config_hotline',
        'config_fax',
        'config_email',
        'config_website',
        'config_link_webmail',
        'config_link_facebook',
        'config_link_youtube',
        'config_link_linkedin',
        'config_map_iframe',
        'config_google_analytics',
    ];

    public function authorize(): bool
    {
        return \App\Support\AdminPermissions::allows($this->user(), 'settings.update');
    }

    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:5000'];

        return [
            'config_logo'              => ['nullable', 'string', 'max:500'],
            'config_logo_en'           => ['nullable', 'string', 'max:500'],
            'config_logo_min'          => ['nullable', 'string', 'max:500'],
            'config_logo_en_min'       => ['nullable', 'string', 'max:500'],
            'config_slogan'            => ['nullable', 'string', 'max:500'],
            'config_slogan_en'         => ['nullable', 'string', 'max:500'],
            'config_address'           => ['nullable', 'string', 'max:500'],
            'config_address_en'        => ['nullable', 'string', 'max:500'],
            'config_hotline'           => ['nullable', 'string', 'max:100'],
            'config_fax'               => ['nullable', 'string', 'max:100'],
            'config_email'             => ['nullable', 'email', 'max:100'],
            'config_website'           => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            'config_link_webmail'      => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            'config_link_facebook'     => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            'config_link_youtube'      => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            'config_link_linkedin'     => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            'config_map_iframe'        => $text,
            'config_google_analytics'  => ['nullable', 'string', 'max:20000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $submitted = array_keys($this->except(['_token', '_method']));
            $unknown = array_values(array_diff($submitted, self::ALLOWED_SETTINGS));

            if (!empty($unknown)) {
                $validator->errors()->add(
                    'settings',
                    'Unknown setting key(s): ' . implode(', ', $unknown)
                );
            }

            $analytics = $this->input('config_google_analytics');
            if (is_string($analytics) && trim($analytics) !== '') {
                $analyticsId = \App\Services\HtmlSanitizerService::googleAnalyticsId($analytics);

                if ($analyticsId === null || strtoupper(trim($analytics)) !== $analyticsId) {
                    $validator->errors()->add(
                        'config_google_analytics',
                        'Chỉ chấp nhận Google Analytics 4 Measurement ID (dạng G-XXXXXXXXXX). Không dán HTML/JavaScript hoặc mã nhúng; hệ thống chỉ xuất snippet gtag cố định.'
                    );
                }
            }

            $map = $this->input('config_map_iframe');
            if (is_string($map) && trim($map) !== ''
                && \App\Services\HtmlSanitizerService::mapEmbedUrl($map) === null) {
                $validator->errors()->add(
                    'config_map_iframe',
                    'Chỉ chấp nhận URL nhúng Google Maps (https://www.google.com/maps/embed?...) hoặc thẻ <iframe> Google Maps hợp lệ.'
                );
            }
        });
    }
}
