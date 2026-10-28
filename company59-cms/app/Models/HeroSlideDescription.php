<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class HeroSlideDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['hero_slide_id', 'language_id'];
    protected $table = 'hero_slide_description';
    public $incrementing = false;
    protected $fillable = [
        'hero_slide_id', 'language_id', 'badge_text_1', 'badge_icon_1',
        'badge_text_2', 'badge_icon_2', 'title', 'description',
        'cta_primary_text', 'cta_primary_link', 'cta_primary_icon',
        'cta_secondary_text', 'cta_secondary_link'
    ];
}
