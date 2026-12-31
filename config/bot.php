<?php

return [
    // The WhatsApp booking bot stays off until this is true on the server.
    // WEVLIX_SENDING_ENABLED must be true as well.
    'enabled' => (bool) env('BOOKING_BOT_ENABLED', false),

    // Approved Wevlix templates for the first message after a reservation, one for each language.
    // Their blanks: {{1}} activity, {{2}} date, {{3}} time.
    'templates' => [
        'ar' => env('BOOKING_BOT_TEMPLATE_AR'),
        'en' => env('BOOKING_BOT_TEMPLATE_EN'),
    ],

    // First messages to one number in 24 hours, so that nobody can use the form to flood a phone.
    'first_messages_per_day' => 3,
];
