<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CongtrinhxaydungImage extends Model
{
    protected $table = 'congtrinhxaydung_image';
    protected $primaryKey = 'congtrinhxaydung_image_id';
    protected $fillable = ['congtrinhxaydung_id', 'image', 'caption', 'image_sort_order'];
}
