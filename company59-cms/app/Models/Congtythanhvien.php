<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Congtythanhvien extends Model
{
    use HasFactory;

    protected $table = 'congtythanhvien';
    protected $primaryKey = 'congtythanhvien_id';
    protected $fillable = [
        'logo', 'image', 'image_og', 'region', 'phone', 'email',
        'website', 'address', 'established_year', 'sort_order', 'status'
    ];

    public function descriptions()
    {
        return $this->hasMany(CongtythanhvienDescription::class, 'congtythanhvien_id', 'congtythanhvien_id');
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
