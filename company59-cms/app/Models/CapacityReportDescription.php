<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapacityReportDescription extends Model
{
    protected $table = 'capacity_report_description';
    public $incrementing = false;
    protected $fillable = ['report_id', 'language_id', 'title', 'description'];
}
