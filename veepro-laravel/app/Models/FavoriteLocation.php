<?php

namespace App\Models;

class FavoriteLocation extends VeeproModel
{
    protected $table = 'FavoriteLocation';
    protected function casts(): array { return ['createdAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
    public function location() { return $this->belongsTo(Location::class, 'locationId', 'id'); }
}
