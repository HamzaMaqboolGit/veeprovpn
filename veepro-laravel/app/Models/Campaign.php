<?php

namespace App\Models;

class Campaign extends VeeproModel
{
    protected $table = 'Campaign';

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'startsAt' => 'datetime',
            'endsAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function events() { return $this->hasMany(CampaignEvent::class, 'campaignId', 'id'); }
    public function package() { return $this->belongsTo(Package::class, 'packageId', 'id'); }
}
