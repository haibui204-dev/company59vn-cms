<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class CapacityReportDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['report_id', 'language_id'];
    protected $table = 'capacity_report_description';
    public $incrementing = false;
    protected $fillable = ['report_id', 'language_id', 'title', 'description'];
}
