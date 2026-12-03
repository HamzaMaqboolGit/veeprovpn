<?php

namespace App\Models;

class RolePermission extends VeeproModel
{
    protected $table = 'RolePermission';
    public $incrementing = false;
    public function role() { return $this->belongsTo(Role::class, 'roleId', 'id'); }
    public function permission() { return $this->belongsTo(Permission::class, 'permissionId', 'id'); }
}
