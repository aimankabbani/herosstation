<?php

// Replies of the WhatsApp booking bot. They only state what is stored in the admin panel.
return [
    'menu' => "How can we help? Reply with a number:\n1. My booking\n2. Change my booking\n3. Cancel my booking\n4. Prices\n5. Opening hours\n0. Talk to our team",
    'not_understood' => 'Sorry, I did not understand that.',
    'welcome' => 'You are welcome!',

    'first_message' => 'We received your booking request: :site, :date at :time. Our team will confirm it.',
    'status_new' => 'Your booking request: :site, :date at :time. Our team has not confirmed it yet.',
    'status_confirmed' => 'Your booking is confirmed: :site, :date at :time.',
    'change_pending' => 'You asked to move it to :date at :time. Our team has not accepted the change yet.',
    'no_booking' => 'I cannot find an upcoming booking for this number. Reply 0 to talk to our team.',

    'choose_booking' => 'Which booking? Reply with its number:',
    'choose_site' => 'Which activity? Reply with its number:',
    'booking_line' => ':site, :date at :time',

    'ask_date' => 'Which new date would you like? For example 25/01 or tomorrow.',
    'bad_date' => 'Please write a date from today on, for example 25/01.',
    'ask_time' => 'What time on :date? For example 17:30 or 5 pm.',
    'bad_time' => 'Please write a coming time, for example 17:30 or 5 pm.',
    'change_sent' => 'I passed your request to our team: :site, :date at :time. Your current booking stays as it is until they accept the change.',

    'ask_cancel' => 'Do you want to cancel this booking? :site, :date at :time. Reply yes or no.',
    'cancelled' => 'Your booking is cancelled: :site, :date at :time.',
    'kept' => 'Nothing was cancelled. Your booking stays as it is.',

    'prices' => "Prices, :site:\n:text",
    'hours' => "Opening hours, :site:\n:text",
    'no_prices' => 'I do not have the prices for :site here. Reply 0 to ask our team.',
    'no_hours' => 'I do not have the opening hours for :site here. Reply 0 to ask our team.',

    'staff' => 'I passed this chat to our team. They will reply to you here. To return to the menu, reply "menu".',

    'staff_confirmed' => 'Good news, your booking is confirmed: :site, :date at :time.',
    'staff_change_accepted' => 'Your booking was changed and is confirmed: :site, :date at :time.',
    'staff_change_declined' => 'Sorry, we cannot make the change you asked for. Your booking stays: :site, :date at :time.',
    'staff_cancelled' => 'Your booking was cancelled by our team: :site, :date at :time. Reply 0 to talk to us.',
];
