<?php

namespace App\Http\Resources;

use App\Services\LanguageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $langId = LanguageService::getLanguageId();
        $desc = $this->description($langId);

        return [
            'id'             => $this->congtrinhxaydung_id,
            'category_id'    => $this->category_id,
            'category_name'  => $this->category?->description($langId)?->name,
            'name'           => $desc?->name ?? '',
            'slug'           => $this->slug ?? ('cong-trinh-' . $this->congtrinhxaydung_id),
            'image'          => $this->image ? url($this->image) : null,
            'intro'          => $desc?->intro ?? '',
            'description'    => $desc?->description ?? '',
            'investor'       => $this->investor,
            'location'       => $this->location,
            'scale'          => $this->scale,
            'execution_time' => $this->execution_time,
            'role'           => $this->role,
            'featured'       => (bool) $this->noibat,
            'viewed'         => (int) $this->viewed,
            'sort_order'     => (int) $this->sort_order,
            'gallery'        => $this->whenLoaded('images', function () {
                return $this->images->map(function ($img) {
                    return [
                        'id'      => $img->image_id,
                        'image'   => url($img->image),
                        'caption' => $img->caption,
                    ];
                });
            }),
            'seo' => [
                'meta_title'       => $desc?->meta_title ?? $desc?->name,
                'meta_description' => $desc?->meta_description ?? $desc?->intro,
            ],
            'created_at'     => $this->created_at?->toIso8601String(),
            'updated_at'     => $this->updated_at?->toIso8601String(),
        ];
    }
}
