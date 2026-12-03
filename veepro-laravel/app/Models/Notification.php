<?php

namespace App\Models;

class Notification extends VeeproModel
{
    protected $table = 'Notification';
    protected function casts(): array { return ['scheduledAt' => 'datetime', 'expiresAt' => 'datetime', 'createdAt' => 'datetime', 'updatedAt' => 'datetime']; }
    public function campaign() { return $this->belongsTo(Campaign::class, 'campaignId', 'id'); }
    public function userNotifications() { return $this->hasMany(UserNotification::class, 'notificationId', 'id'); }
}
