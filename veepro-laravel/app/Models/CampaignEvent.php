<?php

namespace App\Models;

class CampaignEvent extends VeeproModel
{
    protected $table = 'CampaignEvent';
    protected function casts(): array { return ['metadata' => 'array', 'createdAt' => 'datetime']; }
    public function campaign() { return $this->belongsTo(Campaign::class, 'campaignId', 'id'); }
}
