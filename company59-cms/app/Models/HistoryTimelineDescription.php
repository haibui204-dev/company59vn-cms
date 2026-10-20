<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoryTimelineDescription extends Model
{
    protected $table = 'history_timeline_description';
    public $incrementing = false;
    protected $fillable = ['timeline_id', 'language_id', 'title', 'summary', 'details'];
}
