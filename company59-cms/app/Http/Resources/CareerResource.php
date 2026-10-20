<?php

namespace App\Http\Resources;

use App\Services\LanguageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CareerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $langId = LanguageService::getLanguageId();
        $desc = $this->description($langId);

        return [
            'id'            => $this->recruitment_id,
            'title'         => $desc?->title ?? '',
            'department'    => $desc?->department ?? '',
            'quantity'      => (int) $this->quantity,
            'salary_range'  => $this->salary_range,
            'work_location' => $this->work_location,
            'deadline'      => $this->deadline,
            'requirements'  => $desc?->requirements ?? '',
            'benefits'      => $desc?->benefits ?? '',
            'description'   => $desc?->description ?? '',
            'created_at'    => $this->created_at?->toIso8601String(),
            'updated_at'    => $this->updated_at?->toIso8601String(),
        ];
    }
}
