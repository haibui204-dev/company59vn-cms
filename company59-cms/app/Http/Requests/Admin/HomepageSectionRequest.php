<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HomepageSectionRequest extends FormRequest
{
    /**
     * Section visibility toggles persisted by the controlled homepage manager.
     */
    public const TOGGLES = [
        'home_section_hero_enable',
        'home_section_metrics_enable',
        'home_section_capabilities_enable',
        'home_section_projects_enable',
        'home_section_video_enable',
        'home_section_compliance_enable',
        'home_section_subsidiaries_enable',
        'home_section_news_enable',
        'home_section_careers_enable',
        'home_section_contact_enable',
        'home_section_partners_enable',
    ];

    /**
     * Content key families the controlled homepage manager may write.
     */
    public const ALLOWED_PREFIXES = [
        'hero_stat_',
        'evidence_section_',
        'stat_',
        'video_section_',
        'video_stat_',
        'compliance_',
        'iso_card_',
        'careers_',
    ];

    /**
     * Section titles keep the <span> highlight but no other markup.
     */
    public const TITLE_PREFIXES = [
        'evidence_section_title_',
        'video_section_title_',
        'compliance_title_',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Dynamic rules: only keys the controller is allowed to persist are
     * validated, with the same length ceilings used by SettingUpdateRequest.
     */
    public function rules(): array
    {
        $rules = [];

        foreach (self::TOGGLES as $key) {
            $rules[$key] = ['nullable', 'boolean'];
        }

        foreach (array_keys($this->except(['_token', '_method'])) as $key) {
            if (! is_string($key) || in_array($key, self::TOGGLES, true)) {
                continue;
            }

            foreach (self::ALLOWED_PREFIXES as $prefix) {
                if (! str_starts_with($key, $prefix)) {
                    continue;
                }

                $rules[$key] = $this->isSectionTitle($key)
                    ? ['nullable', 'string', 'max:500']
                    : ['nullable', 'string', 'max:5000'];

                break;
            }
        }

        return $rules;
    }

    private function isSectionTitle(string $key): bool
    {
        foreach (self::TITLE_PREFIXES as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
