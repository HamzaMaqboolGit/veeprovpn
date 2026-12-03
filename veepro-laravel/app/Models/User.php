<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'User';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $hidden = ['passwordHash', 'remember_token'];
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'emailVerifiedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return (string) $this->passwordHash;
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'UserRole', 'userId', 'roleId');
    }

    public function subscriptions() { return $this->hasMany(Subscription::class, 'userId', 'id'); }
    public function guestAccount() { return $this->hasOne(GuestAccount::class, 'userId', 'id'); }
    public function sessions() { return $this->hasMany(Session::class, 'userId', 'id'); }
    public function devices() { return $this->hasMany(Device::class, 'userId', 'id'); }
    public function proxySessions() { return $this->hasMany(ProxySession::class, 'userId', 'id'); }
    public function bandwidthUsage() { return $this->hasMany(BandwidthUsage::class, 'userId', 'id'); }
    public function usageRecords() { return $this->hasManyThrough(UsageRecord::class, BandwidthUsage::class, 'userId', 'usageId', 'id', 'id'); }
    public function payments() { return $this->hasMany(Payment::class, 'userId', 'id'); }
    public function invoices() { return $this->hasMany(Invoice::class, 'userId', 'id'); }
    public function couponRedemptions() { return $this->hasMany(CouponRedemption::class, 'userId', 'id'); }
    public function favorites() { return $this->belongsToMany(Location::class, 'FavoriteLocation', 'userId', 'locationId'); }
    public function notifications() { return $this->belongsToMany(Notification::class, 'UserNotification', 'userId', 'notificationId')->withPivot('readAt'); }
    public function userPreference() { return $this->hasOne(UserPreference::class, 'userId', 'id'); }
    public function feedback() { return $this->hasMany(Feedback::class, 'userId', 'id'); }
    public function auditLogs() { return $this->hasMany(AuditLog::class, 'userId', 'id'); }
}
