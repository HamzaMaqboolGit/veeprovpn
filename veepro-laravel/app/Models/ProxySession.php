<?php

namespace App\Models;

class ProxySession extends VeeproModel
{
    protected $table = 'ProxySession';

    protected function casts(): array { return ['startedAt' => 'datetime', 'endedAt' => 'datetime']; }

    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
    public function server() { return $this->belongsTo(ProxyServer::class, 'serverId', 'id'); }
}
