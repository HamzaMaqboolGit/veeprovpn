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
    public function popupTemplate() { return $this->belongsTo(PopupTemplate::class, 'popupTemplateId', 'id'); }
    public function notifications() { return $this->hasMany(Notification::class, 'campaignId', 'id'); }
}
