<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class LangDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['lang_id', 'language_id'];
    protected $table = 'lang_description';
    public $incrementing = false;
    protected $fillable = ['lang_id', 'language_id', 'name'];
}
