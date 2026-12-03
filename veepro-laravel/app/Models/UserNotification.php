<?php

namespace App\Models;

class UserNotification extends VeeproModel
{
    protected $table = 'UserNotification';
    protected function casts(): array { return ['readAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
    public function notification() { return $this->belongsTo(Notification::class, 'notificationId', 'id'); }
}
