<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class CongtrinhxaydungDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['congtrinhxaydung_id', 'language_id'];
    protected $table = 'congtrinhxaydung_description';
    public $incrementing = false;
    protected $fillable = [
        'congtrinhxaydung_id', 'language_id', 'name', 'intro', 'description',
        'meta_title', 'meta_description', 'meta_keyword', 'meta_title_og', 'meta_description_og'
    ];
}
