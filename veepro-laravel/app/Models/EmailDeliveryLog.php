<?php

namespace App\Models;

class EmailDeliveryLog extends VeeproModel
{
    protected $table = 'EmailDeliveryLog';
    protected function casts(): array { return ['metadata' => 'array', 'createdAt' => 'datetime']; }
    public function template() { return $this->belongsTo(EmailTemplate::class, 'templateId', 'id'); }
}
