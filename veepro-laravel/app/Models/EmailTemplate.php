<?php

namespace App\Models;

class EmailTemplate extends VeeproModel
{
    protected $table = 'EmailTemplate';
    protected function casts(): array { return ['variables' => 'array', 'enabled' => 'boolean', 'isSystem' => 'boolean', 'createdAt' => 'datetime', 'updatedAt' => 'datetime']; }
    public function deliveryLogs() { return $this->hasMany(EmailDeliveryLog::class, 'templateId', 'id'); }
}
