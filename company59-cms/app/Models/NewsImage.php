<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsImage extends Model
{
    protected $table = 'news_image';
    protected $primaryKey = 'news_image_id';
    protected $fillable = ['news_id', 'image', 'caption', 'image_sort_order'];

    public function news()
    {
        return $this->belongsTo(News::class, 'news_id', 'news_id');
    }
}
