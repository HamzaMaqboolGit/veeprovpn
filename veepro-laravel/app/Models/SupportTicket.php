<?php

namespace App\Models;

class SupportTicket extends VeeproModel
{
    protected $table = 'SupportTicket';

    protected function casts(): array
    {
        return [
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }
}
