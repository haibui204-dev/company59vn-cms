<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Award extends Model
{
    protected $table = 'awards';
    protected $fillable = [
        'badge_image',
        'awarding_body',
        'year_awarded',
        'sort_order',
        'is_featured',
        'is_active',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_active'   => 'boolean',
        'year_awarded' => 'integer',
        'sort_order'  => 'integer',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(AwardTranslation::class, 'award_id');
    }

    public function translation(string $locale = 'vi')
    {
        return $this->translations()->where('locale', $locale)->first();
    }
}
