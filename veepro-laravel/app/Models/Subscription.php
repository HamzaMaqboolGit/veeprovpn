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

    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
    public function package() { return $this->belongsTo(Package::class, 'packageId', 'id'); }
    public function history() { return $this->hasMany(SubscriptionHistory::class, 'subscriptionId', 'id'); }
}
