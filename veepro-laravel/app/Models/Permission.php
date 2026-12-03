<?php

namespace App\Models;

class Permission extends VeeproModel
{
    protected $table = 'Permission';
    public function roles() { return $this->belongsToMany(Role::class, 'RolePermission', 'permissionId', 'roleId'); }
}
