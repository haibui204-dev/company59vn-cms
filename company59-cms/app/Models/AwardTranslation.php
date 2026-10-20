<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AwardTranslation extends Model
{
    protected $table = 'award_translations';
    protected $fillable = [
        'award_id',
        'locale',
        'title',
        'description',
    ];

    public function award(): BelongsTo
    {
        return $this->belongsTo(Award::class, 'award_id');
    }
}
