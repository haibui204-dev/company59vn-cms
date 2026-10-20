<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DuandautuImage extends Model
{
    protected $table = 'duandautu_image';
    protected $primaryKey = 'duandautu_image_id';
    protected $fillable = ['duandautu_id', 'image', 'image_sort_order'];
}
