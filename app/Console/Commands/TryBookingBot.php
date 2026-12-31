<?php

namespace App\Console\Commands;

use App\Http\Services\BookingBot;
use App\Models\BotConversation;
use App\Models\Reservation;
use App\Models\Site;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TryBookingBot extends Command
{
    protected $signature = 'bot:try {--en : Start in English}';

    protected $description = 'Chat with the booking bot here, with a made-up booking. Sends nothing and saves nothing';

    public function handle(BookingBot $bot): int
    {
        $site = Site::orderBy('id')->first();
        if (! $site) {
            $this->error('There are no sites yet.');

            return self::FAILURE;
        }

        DB::beginTransaction();
        try {
            $locale = $this->option('en') ? 'en' : 'ar';
            $booking = Reservation::create([
                'site_id' => $site->id, 'phone_number' => '-', 'customer_phone' => '+000',
                'date' => now(config('messages.timezone'))->addDays(2)->toDateString(), 'time' => '18:00', 'locale' => $locale,
            ]);
            $chat = BotConversation::create(['phone' => '+000', 'locale' => $locale]);

            $this->info($bot->describe('first_message', $booking, $locale));
            $this->comment('Write as the customer. An empty line ends the chat.');
            while (filled($text = $this->ask('>'))) {
                $this->info($bot->reply($chat, $text) ?? '(The bot is silent. Your team answers now. Write "menu" to return.)');
            }
        } finally {
            DB::rollBack();
        }

        return self::SUCCESS;
    }
}
