<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class MenuDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['menu_id', 'language_id'];
    protected $table = 'menu_description';
    public $incrementing = false;
    protected $fillable = ['menu_id', 'language_id', 'name'];
}
