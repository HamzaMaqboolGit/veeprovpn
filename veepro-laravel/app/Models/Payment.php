<?php

namespace App\Models;

class Payment extends VeeproModel
{
    protected $table = 'Payment';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paidAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }
}
