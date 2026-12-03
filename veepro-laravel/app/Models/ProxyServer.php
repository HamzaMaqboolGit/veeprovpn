<?php

namespace App\Models;

class ProxyServer extends VeeproModel
{
    protected $table = 'ProxyServer';
    protected $hidden = ['passwordEncrypted'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'healthy' => 'boolean',
            'lastCheckedAt' => 'datetime',
        ];
    }

    public function location() { return $this->belongsTo(Location::class, 'locationId', 'id'); }
    public function healthChecks() { return $this->hasMany(ServerHealth::class, 'serverId', 'id'); }
    public function sessions() { return $this->hasMany(ProxySession::class, 'serverId', 'id'); }
    public function packages() { return $this->belongsToMany(Package::class, 'PackageServer', 'serverId', 'packageId'); }
}
