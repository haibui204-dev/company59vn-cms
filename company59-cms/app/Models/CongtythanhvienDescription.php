<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CongtythanhvienDescription extends Model
{
    protected $table = 'congtythanhvien_description';
    public $incrementing = false;
    protected $fillable = [
        'congtythanhvien_id', 'language_id', 'name', 'short_intro',
        'description', 'key_projects', 'meta_title', 'meta_description'
    ];
}
