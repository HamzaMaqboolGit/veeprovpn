<?php

namespace App\Models;

class ProxyServer extends VeeproModel
{
    protected $table = 'ProxyServer';

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'healthy' => 'boolean',
            'lastCheckedAt' => 'datetime',
        ];
    }
}
