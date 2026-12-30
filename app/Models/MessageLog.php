<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageLog extends Model
{
    public const PENDING = 'pending';
    public const SENT = 'sent';
    public const FAILED = 'failed';

    protected $fillable = ['message_rule_id', 'phone', 'name', 'birthday_on', 'status', 'provider_message_id', 'error', 'attempts', 'sent_at'];

    protected $casts = [
        'attempts' => 'integer',
        'sent_at' => 'datetime',
    ];

    public function rule()
    {
        return $this->belongsTo(MessageRule::class, 'message_rule_id');
    }
}
