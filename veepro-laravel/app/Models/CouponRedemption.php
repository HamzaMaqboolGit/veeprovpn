<?php

namespace App\Models;

class CouponRedemption extends VeeproModel
{
    protected $table = 'CouponRedemption';
    protected function casts(): array { return ['redeemedAt' => 'datetime']; }
    public function coupon() { return $this->belongsTo(Coupon::class, 'couponId', 'id'); }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
