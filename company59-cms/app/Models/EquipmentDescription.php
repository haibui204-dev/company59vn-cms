<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentDescription extends Model
{
    protected $table = 'equipment_description';
    public $incrementing = false;
    protected $fillable = ['equipment_id', 'language_id', 'name', 'specs', 'description'];
}
