<?php

namespace App\Http\Services;

use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Models\Reservation;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Carries the booking bot's messages over WhatsApp. Does nothing while the bot is switched off. */
class BotMessenger
{
    public function __construct(private WevlixService $whatsapp, private BookingBot $bot)
    {
    }

    public function enabled(): bool
    {
        return config('bot.enabled') && $this->whatsapp->canSendToCustomers();
    }

    /** The first message after a reservation. WhatsApp only allows an approved template here. */
    public function start(Reservation $booking): bool
    {
        $locale = $booking->locale === 'en' ? 'en' : 'ar';
        $template = config("bot.templates.$locale");
        $phone = WevlixService::phone($booking->customer_phone);
        if (! $this->enabled() || ! $template || $phone === '') {
            return false;
        }

        $limit = 'bot-first:' . sha1($phone);
        if (RateLimiter::tooManyAttempts($limit, config('bot.first_messages_per_day'))) {
            return false;
        }
        RateLimiter::hit($limit, 86400);

        $chat = BotConversation::firstOrCreate(['phone' => $phone], ['locale' => $locale]);
        $result = $this->whatsapp->sendTemplate($phone, $template, [
            $locale === 'ar' ? $booking->site->name_ar : $booking->site->name_en,
            date('d/m/Y', strtotime($booking->date)),
            substr($booking->time, 0, 5),
        ], "booking-{$booking->id}");
        $this->record($chat, BotMessage::BOT, $this->bot->describe('first_message', $booking, $locale), $result);

        return $result['accepted'];
    }

    /** One message from a customer. The same message arriving twice is answered once. */
    public function receive(string $phone, string $text, string $messageId, CarbonInterface $sentAt): void
    {
        $phone = WevlixService::phone($phone);
        if (! $this->enabled() || $phone === '' || $sentAt->lt(now()->subDay())) {
            return;
        }

        $chat = BotConversation::firstOrCreate(['phone' => $phone], [
            'locale' => Reservation::where('customer_phone', $phone)->latest('id')->value('locale') ?? 'ar',
        ]);
        $message = BotMessage::createOrFirst(
            ['provider_message_id' => $messageId],
            ['bot_conversation_id' => $chat->id, 'sender' => BotMessage::CUSTOMER, 'body' => $text],
        );
        if (! $message->wasRecentlyCreated) {
            return;
        }

        $chat->last_inbound_at = $sentAt;
        $answer = $this->bot->reply($chat, $text);
        if ($answer !== null && ! $this->send($chat, BotMessage::BOT, $answer)) {
            $chat->update(['needs_staff' => true]);
        }
    }

    /** Free text to a customer who wrote within the last 24 hours. */
    public function send(BotConversation $chat, string $sender, string $text): bool
    {
        if (! $this->enabled() || ! $chat->canReceiveText()) {
            return false;
        }
        $result = $this->whatsapp->sendText($chat->phone, $text, 'chat-' . Str::uuid());
        $this->record($chat, $sender, $text, $result);

        return $result['accepted'];
    }

    /** Tell the customer what staff decided. False when they could not be told on WhatsApp. */
    public function tell(Reservation $booking, string $key): bool
    {
        $chat = BotConversation::firstWhere('phone', WevlixService::phone($booking->customer_phone));

        return $chat && $this->send($chat, BotMessage::BOT, $this->bot->describe($key, $booking, $chat->locale));
    }

    private function record(BotConversation $chat, string $sender, string $text, array $result): void
    {
        $chat->messages()->create([
            'sender' => $sender,
            'body' => $text,
            'provider_message_id' => $result['message_id'],
            'error' => $result['error'],
        ]);
    }
}
