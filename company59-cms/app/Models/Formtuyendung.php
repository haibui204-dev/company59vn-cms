<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Formtuyendung extends Model
{
    use HasFactory;

    protected $table = 'formtuyendung';
    protected $primaryKey = 'formtuyendung_id';
    protected $fillable = ['recruitment_id', 'fullname', 'phone', 'email', 'position', 'cv_file', 'note', 'status'];

    public function recruitment()
    {
        return $this->belongsTo(Recruitment::class, 'recruitment_id', 'recruitment_id');
    }
}
