<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;

class EquipmentDescription extends Model
{
    use HasCompositeKey;

    protected $compositeKey = ['equipment_id', 'language_id'];
    protected $table = 'equipment_description';
    public $incrementing = false;
    protected $fillable = ['equipment_id', 'language_id', 'name', 'specs', 'description'];
}
