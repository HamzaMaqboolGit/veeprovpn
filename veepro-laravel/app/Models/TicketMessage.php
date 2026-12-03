<?php

namespace App\Models;

class TicketMessage extends VeeproModel
{
    protected $table = 'TicketMessage';
    protected function casts(): array { return ['internal' => 'boolean', 'createdAt' => 'datetime']; }
    public function ticket() { return $this->belongsTo(SupportTicket::class, 'ticketId', 'id'); }
}
