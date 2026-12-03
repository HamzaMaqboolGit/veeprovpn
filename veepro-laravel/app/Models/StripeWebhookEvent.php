<?php

namespace App\Models;

class StripeWebhookEvent extends VeeproModel
{
    protected $table = 'StripeWebhookEvent';
    protected function casts(): array { return ['payload' => 'array', 'published' => 'boolean', 'receivedAt' => 'datetime', 'processedAt' => 'datetime', 'updatedAt' => 'datetime']; }
}
