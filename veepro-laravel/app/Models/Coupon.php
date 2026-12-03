<?php

namespace App\Models;

class Coupon extends VeeproModel
{
    protected $table = 'Coupon';
    protected function casts(): array { return ['packageIds' => 'array', 'billingCycles' => 'array', 'startsAt' => 'datetime', 'expiresAt' => 'datetime', 'active' => 'boolean', 'firstTimeOnly' => 'boolean']; }
}
