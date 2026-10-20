<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GioithieuDescription extends Model
{
    protected $table = 'gioithieu_description';
    public $incrementing = false;
    protected $fillable = [
        'gioithieu_id', 'language_id', 'name', 'description',
        'meta_title', 'meta_description', 'meta_keyword', 'meta_title_og', 'meta_description_og'
    ];
}
