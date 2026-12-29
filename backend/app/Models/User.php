<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable
{
    protected $table = 'users';
    public $timestamps = false;
    protected $fillable = ['full_name', 'email', 'password_hash', 'phone', 'role'];
    protected $hidden = ['password_hash'];
    protected $casts = ['created_at' => 'datetime'];

    // Model này không khai báo phương thức riêng.
}
