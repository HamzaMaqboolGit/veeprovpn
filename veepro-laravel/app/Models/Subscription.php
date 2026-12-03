<?php

namespace App\Models;

class Subscription extends VeeproModel
{
    protected $table = 'Subscription';

    protected function casts(): array
    {
        return [
            'currentPeriodStart' => 'datetime',
            'currentPeriodEnd' => 'datetime',
            'cancelAtPeriodEnd' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }
}
