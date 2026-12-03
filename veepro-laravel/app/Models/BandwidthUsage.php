<?php

namespace App\Models;

class BandwidthUsage extends VeeproModel
{
    protected $table = 'BandwidthUsage';

    protected function casts(): array { return ['downloadBytes' => 'integer', 'uploadBytes' => 'integer', 'periodStart' => 'datetime', 'periodEnd' => 'datetime']; }
}
