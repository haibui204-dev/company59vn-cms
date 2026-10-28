<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class HistoryTimelineDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['timeline_id', 'language_id'];
    protected $table = 'history_timeline_description';
    public $incrementing = false;
    protected $fillable = ['timeline_id', 'language_id', 'title', 'summary', 'details'];
}
