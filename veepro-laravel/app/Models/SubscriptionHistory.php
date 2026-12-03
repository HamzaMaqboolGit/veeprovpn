<?php

namespace App\Models;

class SubscriptionHistory extends VeeproModel
{
    protected $table = 'SubscriptionHistory';
    protected function casts(): array { return ['createdAt' => 'datetime']; }
    public function subscription() { return $this->belongsTo(Subscription::class, 'subscriptionId', 'id'); }
}
