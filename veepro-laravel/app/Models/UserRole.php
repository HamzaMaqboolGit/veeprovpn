<?php

namespace App\Models;

class UserRole extends VeeproModel
{
    protected $table = 'UserRole';
    public $incrementing = false;
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
    public function role() { return $this->belongsTo(Role::class, 'roleId', 'id'); }
}
