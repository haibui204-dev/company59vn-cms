<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class NewsDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['news_id', 'language_id'];
    protected $table = 'news_description';
    public $incrementing = false;
    protected $fillable = [
        'news_id', 'language_id', 'name', 'intro', 'description',
        'meta_title', 'meta_description', 'meta_keyword', 'meta_title_og', 'meta_description_og'
    ];
}
