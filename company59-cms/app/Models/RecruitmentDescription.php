<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class RecruitmentDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['recruitment_id', 'language_id'];
    protected $table = 'recruitment_description';
    public $incrementing = false;
    protected $fillable = [
        'recruitment_id', 'language_id', 'title', 'department', 'requirements',
        'benefits', 'description', 'pdf', 'meta_title', 'meta_description',
        'meta_keyword', 'meta_title_og', 'meta_description_og'
    ];
}
