<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecruitmentDescription extends Model
{
    protected $table = 'recruitment_description';
    public $incrementing = false;
    protected $fillable = [
        'recruitment_id', 'language_id', 'title', 'department', 'requirements',
        'benefits', 'description', 'pdf', 'meta_title', 'meta_description',
        'meta_keyword', 'meta_title_og', 'meta_description_og'
    ];
}
