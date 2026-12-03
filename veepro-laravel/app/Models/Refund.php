<?php

namespace App\Models;

class Refund extends VeeproModel
{
    protected $table = 'Refund';
    protected function casts(): array { return ['amount' => 'decimal:2', 'createdAt' => 'datetime']; }
    public function payment() { return $this->belongsTo(Payment::class, 'paymentId', 'id'); }
}
