<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotConversation extends Model
{
    protected $fillable = ['phone', 'locale', 'state', 'needs_staff', 'last_inbound_at'];

    protected $attributes = ['locale' => 'ar', 'needs_staff' => false];

    protected $casts = [
        'state' => 'array',
        'needs_staff' => 'boolean',
        'last_inbound_at' => 'datetime',
    ];

    public function messages()
    {
        return $this->hasMany(BotMessage::class)->orderBy('id');
    }

    /** WhatsApp allows free text only within 24 hours of the customer's last message. */
    public function canReceiveText(): bool
    {
        return $this->last_inbound_at !== null && $this->last_inbound_at->gt(now()->subDay());
    }
}
