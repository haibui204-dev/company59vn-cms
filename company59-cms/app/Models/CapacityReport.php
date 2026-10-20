<?php

namespace App\Models;

use App\Services\LanguageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CapacityReport extends Model
{
    use HasFactory;

    protected $table = 'capacity_report';
    protected $primaryKey = 'report_id';
    protected $fillable = ['file_pdf', 'file_size', 'file_version', 'download_count', 'sort_order', 'status'];

    public function descriptions()
    {
        return $this->hasMany(CapacityReportDescription::class, 'report_id', 'report_id');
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
