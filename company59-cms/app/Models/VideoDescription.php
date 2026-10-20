<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoDescription extends Model
{
    protected $table = 'video_description';
    public $incrementing = false;
    protected $fillable = ['video_id', 'language_id', 'name', 'description'];
}
