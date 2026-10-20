<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CopyrightDescription extends Model
{
    protected $table = 'copyright_description';
    public $incrementing = false;
    protected $fillable = ['copyright_id', 'language_id', 'name', 'description'];
}
