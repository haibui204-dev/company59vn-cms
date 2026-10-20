<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'user';
    protected $primaryKey = 'user_id';
    protected $fillable = ['username', 'password', 'email', 'fullname', 'role', 'status', 'last_login', 'remember_token'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = [
        'last_login' => 'datetime',
    ];
}
