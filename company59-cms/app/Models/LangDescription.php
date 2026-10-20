<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LangDescription extends Model
{
    protected $table = 'lang_description';
    public $incrementing = false;
    protected $fillable = ['lang_id', 'language_id', 'name'];
}
