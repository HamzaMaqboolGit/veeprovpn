<?php

namespace App\Models;

class Role extends VeeproModel
{
    protected $table = 'Role';

    public function users() { return $this->belongsToMany(User::class, 'UserRole', 'roleId', 'userId'); }
    public function permissions() { return $this->belongsToMany(Permission::class, 'RolePermission', 'roleId', 'permissionId'); }
}
