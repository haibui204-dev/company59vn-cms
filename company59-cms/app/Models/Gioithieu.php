<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gioithieu extends Model
{
    use HasFactory;

    protected $table = 'gioithieu';
    protected $primaryKey = 'gioithieu_id';
    protected $fillable = ['cate', 'image_chutich', 'image_home', 'image_og', 'ishome', 'sort_order', 'status'];

    public function descriptions()
    {
        return $this->hasMany(GioithieuDescription::class, 'gioithieu_id', 'gioithieu_id');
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
