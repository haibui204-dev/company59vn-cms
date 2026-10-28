<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class VideoDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['video_id', 'language_id'];
    protected $table = 'video_description';
    public $incrementing = false;
    protected $fillable = ['video_id', 'language_id', 'name', 'description'];
}
