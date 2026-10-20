<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadershipDescription extends Model
{
    protected $table = 'leadership_description';
    public $incrementing = false;
    protected $fillable = ['leadership_id', 'language_id', 'name', 'role', 'bio', 'credentials'];
}
