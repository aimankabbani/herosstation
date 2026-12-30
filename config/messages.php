<?php

return [
    // Scheduled WhatsApp messages stay off until this is set to true on the server.
    'enabled' => (bool) env('SCHEDULED_MESSAGES_ENABLED', false),

    // Birthdays and sending times are worked out in this time zone.
    'timezone' => env('SCHEDULED_MESSAGES_TIMEZONE', 'Asia/Damascus'),

    // If the server was down at the sending time, still send up to this many hours late (same day only).
    'catch_up_hours' => 3,

    // Estimated price of one message in US dollars, only used to show the admin what a rule may cost.
    'price' => (float) env('WHATSAPP_MESSAGE_PRICE', 0.10),

    // How many times a failed message is tried in total.
    'max_attempts' => 3,
];
