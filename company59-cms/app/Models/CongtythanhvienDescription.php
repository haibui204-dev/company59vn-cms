<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class CongtythanhvienDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['congtythanhvien_id', 'language_id'];
    protected $table = 'congtythanhvien_description';
    public $incrementing = false;
    protected $fillable = [
        'congtythanhvien_id', 'language_id', 'name', 'short_intro',
        'description', 'key_projects', 'meta_title', 'meta_description'
    ];
}
