<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class CategoryDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['category_id', 'language_id'];
    protected $table = 'category_description';
    public $incrementing = false;
    protected $fillable = ['category_id', 'language_id', 'name', 'description', 'meta_title', 'meta_description', 'meta_keyword'];
}
