<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class LeadershipDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['leadership_id', 'language_id'];
    protected $table = 'leadership_description';
    public $incrementing = false;
    protected $fillable = ['leadership_id', 'language_id', 'name', 'role', 'bio', 'credentials'];
}
