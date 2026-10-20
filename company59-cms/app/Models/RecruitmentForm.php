<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecruitmentForm extends Model
{
    protected $table = 'recruitment_form';
    protected $primaryKey = 'recruitment_form_id';
    protected $fillable = ['recruitment_id', 'file', 'title', 'title1', 'stt'];
}
