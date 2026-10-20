<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Leadership extends Model
{
    use HasFactory;

    protected $table = 'leadership';
    protected $primaryKey = 'leadership_id';
    protected $fillable = ['avatar', 'military_rank', 'leadership_group', 'projects_count', 'experience_years', 'awards_count', 'sort_order', 'status'];

    public function descriptions()
    {
        return $this->hasMany(LeadershipDescription::class, 'leadership_id', 'leadership_id');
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

    public function scopeBoard($query)
    {
        return $query->where('leadership_group', 'board');
    }

    public function scopeDepartmentHeads($query)
    {
        return $query->where('leadership_group', 'department_heads');
    }
}
