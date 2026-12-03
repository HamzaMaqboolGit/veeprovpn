<?php

namespace App\Models;

class ServerHealth extends VeeproModel
{
    protected $table = 'ServerHealth';
    protected function casts(): array { return ['healthy' => 'boolean', 'checkedAt' => 'datetime', 'createdAt' => 'datetime']; }
    public function server() { return $this->belongsTo(ProxyServer::class, 'serverId', 'id'); }
}
