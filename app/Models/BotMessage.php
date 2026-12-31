<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotMessage extends Model
{
    public const CUSTOMER = 'customer';
    public const BOT = 'bot';
    public const STAFF = 'staff';

    protected $fillable = ['bot_conversation_id', 'sender', 'body', 'provider_message_id', 'error'];
}
