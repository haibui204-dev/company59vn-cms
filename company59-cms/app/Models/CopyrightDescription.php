<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class CopyrightDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['copyright_id', 'language_id'];
    protected $table = 'copyright_description';
    public $incrementing = false;
    protected $fillable = ['copyright_id', 'language_id', 'name', 'description'];
}
