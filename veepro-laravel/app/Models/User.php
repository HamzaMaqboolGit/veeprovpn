<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'User';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'emailVerifiedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return (string) $this->passwordHash;
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'UserRole', 'userId', 'roleId');
    }
}
