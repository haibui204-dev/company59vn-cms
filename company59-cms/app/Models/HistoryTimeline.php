<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoryTimeline extends Model
{
    use HasFactory;

    protected $table = 'history_timeline';
    protected $primaryKey = 'timeline_id';
    protected $fillable = ['year', 'image', 'sort_order', 'status'];

    public function descriptions()
    {
        return $this->hasMany(HistoryTimelineDescription::class, 'timeline_id', 'timeline_id');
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
