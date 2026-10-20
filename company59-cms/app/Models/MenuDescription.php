<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuDescription extends Model
{
    protected $table = 'menu_description';
    public $incrementing = false;
    protected $fillable = ['menu_id', 'language_id', 'name'];
}
