<?php

namespace App\Models;

class PopupTemplate extends VeeproModel
{
    protected $table = 'PopupTemplate';
    protected function casts(): array { return ['configuration' => 'array', 'active' => 'boolean', 'createdAt' => 'datetime', 'updatedAt' => 'datetime']; }
    public function campaigns() { return $this->hasMany(Campaign::class, 'popupTemplateId', 'id'); }
}
