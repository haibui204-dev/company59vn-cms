<?php

namespace App\Http\Resources;

use App\Services\LanguageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $langId = LanguageService::getLanguageId();
        $desc = $this->description($langId);

        return [
            'id'            => $this->news_id,
            'category_id'   => $this->category_id,
            'category_name' => $this->category?->description($langId)?->name,
            'title'         => $desc?->name ?? '',
            'slug'          => $this->slug ?? ('tin-tuc-' . $this->news_id),
            'image'         => $this->image ? url($this->image) : null,
            'intro'         => $desc?->intro ?? '',
            'content'       => $desc?->description ?? '',
            'is_hot'        => (bool) $this->tinhot,
            'viewed'        => (int) $this->viewed,
            'sort_order'    => (int) $this->sort_order,
            'seo' => [
                'meta_title'       => $desc?->meta_title ?? $desc?->name,
                'meta_description' => $desc?->meta_description ?? $desc?->intro,
            ],
            'created_at'    => $this->created_at?->toIso8601String(),
            'updated_at'    => $this->updated_at?->toIso8601String(),
        ];
    }
}
