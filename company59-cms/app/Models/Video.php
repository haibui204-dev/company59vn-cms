<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    use HasFactory;

    protected $table = 'video';
    protected $primaryKey = 'video_id';
    protected $fillable = [
        'image_poster', 'video_type', 'youtube_script', 'filename_mp4',
        'filename_webm', 'isftp', 'ishome', 'related_module', 'related_id',
        'sort_order', 'status'
    ];

    public function descriptions()
    {
        return $this->hasMany(VideoDescription::class, 'video_id', 'video_id');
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
}
