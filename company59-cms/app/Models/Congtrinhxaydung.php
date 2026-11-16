<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Congtrinhxaydung extends Model
{
    use HasFactory;

    protected $table = 'congtrinhxaydung';
    protected $primaryKey = 'congtrinhxaydung_id';
    protected $fillable = [
        'category_id', 'image', 'image_og', 'investor', 'location',
        'scale', 'execution_time', 'role', 'noibat', 'sort_order',
        'status', 'custom_fields', 'viewed', 'slug', 'migration_source_key'
    ];

    protected $casts = [
        'custom_fields' => 'array',
    ];

    public function descriptions()
    {
        return $this->hasMany(CongtrinhxaydungDescription::class, 'congtrinhxaydung_id', 'congtrinhxaydung_id');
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
        return $this->hasMany(CongtrinhxaydungImage::class, 'congtrinhxaydung_id', 'congtrinhxaydung_id')->orderBy('image_sort_order', 'asc');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }
}
