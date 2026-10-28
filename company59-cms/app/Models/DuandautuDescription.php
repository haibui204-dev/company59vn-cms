<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class DuandautuDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['duandautu_id', 'language_id'];
    protected $table = 'duandautu_description';
    public $incrementing = false;
    protected $fillable = [
        'duandautu_id', 'language_id', 'name', 'intro', 'description',
        'meta_title', 'meta_description', 'meta_keyword', 'meta_title_og', 'meta_description_og'
    ];
}
