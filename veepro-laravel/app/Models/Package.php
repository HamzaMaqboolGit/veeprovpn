<?php

namespace App\Models;

class Package extends VeeproModel
{
    protected $table = 'Package';

    protected function casts(): array
    {
        return [
            'monthlyPrice' => 'decimal:2',
            'yearlyPrice' => 'decimal:2',
            'bandwidthBytes' => 'integer',
            'unlimitedBandwidth' => 'boolean',
            'deviceLimit' => 'integer',
            'active' => 'boolean',
            'popular' => 'boolean',
        ];
    }
}
