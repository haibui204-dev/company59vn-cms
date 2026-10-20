<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Recruitment extends Model
{
    use HasFactory;

    protected $table = 'recruitment';
    protected $primaryKey = 'recruitment_id';
    protected $fillable = ['cate', 'image_og', 'deadline', 'quantity', 'salary_range', 'work_location', 'sort_order', 'status'];

    public function descriptions()
    {
        return $this->hasMany(RecruitmentDescription::class, 'recruitment_id', 'recruitment_id');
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

    public function forms()
    {
        return $this->hasMany(RecruitmentForm::class, 'recruitment_id', 'recruitment_id')->orderBy('stt', 'asc');
    }
}
