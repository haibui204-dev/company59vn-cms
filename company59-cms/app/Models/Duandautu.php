<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Duandautu extends Model
{
    use HasFactory;

    protected $table = 'duandautu';
    protected $primaryKey = 'duandautu_id';
    protected $fillable = [
        'category_id', 'image', 'image_og', 'total_capital', 'location',
        'land_area', 'project_status', 'sort_order', 'status',
        'custom_fields', 'viewed', 'slug', 'migration_source_key'
    ];

    protected $casts = [
        'custom_fields' => 'array',
    ];

    public function descriptions()
    {
        return $this->hasMany(DuandautuDescription::class, 'duandautu_id', 'duandautu_id');
    }

    public function description($languageId = null)
    {
        $langId = $languageId ?? LanguageService::getLanguageId();
        if ($this->relationLoaded('descriptions')) {
            return $this->descriptions->firstWhere('language_id', $langId)
                ?? $this->descriptions->firstWhere('language_id', 1)
                ?? $this->descriptions->first();
        }
        return $this->descriptions()->where('language_id', $langId)->first()
            ?? $this->descriptions()->where('language_id', 1)->first();
    }

    public function images()
    {
        return $this->hasMany(DuandautuImage::class, 'duandautu_id', 'duandautu_id')->orderBy('image_sort_order', 'asc');
    }
}
