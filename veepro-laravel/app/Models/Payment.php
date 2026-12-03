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

    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
    public function refunds() { return $this->hasMany(Refund::class, 'paymentId', 'id'); }
}
