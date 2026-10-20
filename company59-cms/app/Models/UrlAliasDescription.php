<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UrlAliasDescription extends Model
{
    use HasFactory;

    protected $table = 'url_alias_description';
    protected $primaryKey = 'url_alias_id';
    protected $fillable = ['query', 'link_than_thien', 'language_id'];
}
