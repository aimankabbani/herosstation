<?php

namespace App\Http\Services;

use App\Models\BotConversation;
use App\Models\Reservation;
use App\Models\Site;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Decides what the booking bot answers. It sends nothing itself.
 *
 * Every answer is a fixed text filled with stored data, so the bot cannot invent a price or promise
 * a booking. Customers can cancel their own booking; a change is only a request until staff accept it.
 */
class BookingBot
{
    /** The answer to one message, or null when the bot should stay silent. */
    public function reply(BotConversation $chat, string $text): ?string
    {
        $chat->locale = BookingBotText::locale($text) ?? $chat->locale;
        $clean = BookingBotText::clean($text);
        $intent = BookingBotText::intent($clean);

        if ($chat->needs_staff) {
            if ($intent !== 'menu') {
                $chat->save();

                return null;
            }
            $chat->needs_staff = false;
        }

        $state = $chat->state ?? [];
        $chat->state = null;

        $answer = match (true) {
            $intent === 'staff' => $this->toStaff($chat),
            $intent === 'menu' => $this->say($chat, 'menu'),
            isset($state['ask']) => $this->continue($chat, $state, $clean, $intent),
            default => $this->handle($chat, $intent, $clean, $state),
        };
        $chat->save();

        return $answer;
    }

    /** What a customer is told about a booking, such as its place and time. */
    public function describe(string $key, Reservation $booking, string $locale, bool $requested = false): string
    {
        return __("bot.$key", [
            'site' => $this->siteName($booking->site, $locale),
            'date' => CarbonImmutable::parse($requested ? $booking->requested_date : $booking->date)->format('d/m/Y'),
            'time' => substr($requested ? $booking->requested_time : $booking->time, 0, 5),
        ], $locale);
    }

    private function handle(BotConversation $chat, ?string $intent, string $clean, array $state = []): string
    {
        if (in_array($intent, ['prices', 'hours'], true)) {
            return $this->info($chat, $intent, $clean);
        }
        if (in_array($intent, ['status', 'change', 'cancel'], true)) {
            $bookings = $this->bookings($chat);

            return match ($bookings->count()) {
                0 => $this->say($chat, 'no_booking'),
                1 => $this->withBooking($chat, $intent, $bookings->first()),
                default => $this->askWhich($chat, $intent, $bookings),
            };
        }
        if ($intent === 'thanks') {
            return $this->say($chat, 'welcome');
        }

        return $this->notUnderstood($chat, $state);
    }

    /** The customer is answering a question the bot asked. */
    private function continue(BotConversation $chat, array $state, string $clean, ?string $intent): string
    {
        // Words such as "cancel" or "prices" start something new. Digits belong to the open question.
        $newTopic = $intent !== null && ! ctype_digit($clean);

        if ($state['ask'] === 'site') {
            $site = ctype_digit($clean) ? Site::find($state['options'][(int) $clean - 1] ?? 0) : $this->siteIn($clean);
            if ($site) {
                return $this->siteInfo($chat, $state['intent'], $site);
            }

            return $newTopic ? $this->handle($chat, $intent, $clean) : $this->notUnderstood($chat, $state);
        }

        if ($state['ask'] === 'booking') {
            $booking = ctype_digit($clean) ? $this->booking($chat, $state['options'][(int) $clean - 1] ?? 0) : null;
            if ($booking) {
                return $this->withBooking($chat, $state['intent'], $booking);
            }

            return $newTopic ? $this->handle($chat, $intent, $clean) : $this->notUnderstood($chat, $state);
        }

        $booking = $this->booking($chat, $state['booking']);
        if (! $booking) {
            return $this->say($chat, 'no_booking');
        }

        if ($state['ask'] === 'cancel') {
            if (! BookingBotText::isYes($clean)) {
                return $this->say($chat, 'kept');
            }
            $booking->update(['status' => Reservation::CANCELLED, 'requested_date' => null, 'requested_time' => null]);

            return $this->describe('cancelled', $booking, $chat->locale);
        }

        if ($state['ask'] === 'date') {
            $date = BookingBotText::date($clean, $this->now());
            if (! $date) {
                return $newTopic ? $this->handle($chat, $intent, $clean) : $this->again($chat, $state, 'bad_date');
            }
            $chat->state = ['ask' => 'time', 'booking' => $booking->id, 'date' => $date];

            return $this->say($chat, 'ask_time', ['date' => CarbonImmutable::parse($date)->format('d/m/Y')]);
        }

        $time = BookingBotText::time($clean);
        if (! $time || CarbonImmutable::parse("{$state['date']} $time", config('messages.timezone'))->lte($this->now())) {
            return $newTopic ? $this->handle($chat, $intent, $clean) : $this->again($chat, $state, 'bad_time');
        }
        $booking->update(['requested_date' => $state['date'], 'requested_time' => $time]);

        return $this->describe('change_sent', $booking, $chat->locale, requested: true);
    }

    private function withBooking(BotConversation $chat, string $intent, Reservation $booking): string
    {
        if ($intent === 'change') {
            $chat->state = ['ask' => 'date', 'booking' => $booking->id];

            return $this->say($chat, 'ask_date');
        }
        if ($intent === 'cancel') {
            $chat->state = ['ask' => 'cancel', 'booking' => $booking->id];

            return $this->describe('ask_cancel', $booking, $chat->locale);
        }

        $answer = $this->describe($booking->status === Reservation::CONFIRMED ? 'status_confirmed' : 'status_new', $booking, $chat->locale);

        return $booking->requested_date
            ? $answer . "\n" . $this->describe('change_pending', $booking, $chat->locale, requested: true)
            : $answer;
    }

    private function askWhich(BotConversation $chat, string $intent, Collection $bookings): string
    {
        $chat->state = ['ask' => 'booking', 'intent' => $intent, 'options' => $bookings->pluck('id')->all()];

        return $this->say($chat, 'choose_booking') . $this->numbered(
            $bookings->map(fn (Reservation $b) => $this->describe('booking_line', $b, $chat->locale))
        );
    }

    /** Prices or hours: of the activity named in the message, else of the booking, else ask. */
    private function info(BotConversation $chat, string $intent, string $clean): string
    {
        $booked = $this->bookings($chat)->pluck('site')->unique('id');
        $site = $this->siteIn($clean) ?? ($booked->count() === 1 ? $booked->first() : null);
        if ($site) {
            return $this->siteInfo($chat, $intent, $site);
        }

        $sites = Site::orderBy('id')->get();
        $chat->state = ['ask' => 'site', 'intent' => $intent, 'options' => $sites->pluck('id')->all()];

        return $this->say($chat, 'choose_site') . $this->numbered($sites->map(fn (Site $s) => $this->siteName($s, $chat->locale)));
    }

    private function siteInfo(BotConversation $chat, string $intent, Site $site): string
    {
        $other = $chat->locale === 'ar' ? 'en' : 'ar';
        $text = trim((string) ($site->settings["{$intent}_{$chat->locale}"] ?? ''))
            ?: trim((string) ($site->settings["{$intent}_$other"] ?? ''));

        return $this->say($chat, $text === '' ? "no_$intent" : $intent, [
            'site' => $this->siteName($site, $chat->locale), 'text' => $text,
        ]);
    }

    private function siteIn(string $clean): ?Site
    {
        return Site::all()->first(function (Site $site) use ($clean) {
            foreach ([$site->name_ar, $site->name_en] as $name) {
                $name = BookingBotText::clean((string) $name);
                $short = trim(preg_replace('/^صاله | hall$/u', '', $name));
                if (BookingBotText::has($clean, $name) || BookingBotText::has($clean, $short)) {
                    return true;
                }
            }

            return false;
        });
    }

    /** First offer the menu. The second time in a row, pass the chat to a person. */
    private function notUnderstood(BotConversation $chat, array $state): string
    {
        if ($state['missed'] ?? false) {
            return $this->toStaff($chat);
        }
        $chat->state = ['missed' => true];

        return $this->say($chat, 'not_understood') . "\n" . $this->say($chat, 'menu');
    }

    private function again(BotConversation $chat, array $state, string $key): string
    {
        if ($state['missed'] ?? false) {
            return $this->toStaff($chat);
        }
        $chat->state = ['missed' => true] + $state;

        return $this->say($chat, $key);
    }

    private function toStaff(BotConversation $chat): string
    {
        $chat->state = null;
        $chat->needs_staff = true;

        return $this->say($chat, 'staff');
    }

    /** The customer's own coming bookings. */
    private function bookings(BotConversation $chat): Collection
    {
        $now = $this->now();

        return Reservation::with('site')
            ->where('customer_phone', $chat->phone)
            ->where('status', '!=', Reservation::CANCELLED)
            ->where(fn ($q) => $q
                ->where('date', '>', $now->toDateString())
                ->orWhere(fn ($q) => $q->where('date', $now->toDateString())->where('time', '>=', $now->format('H:i:s'))))
            ->orderBy('date')->orderBy('time')->orderBy('id')
            ->get();
    }

    private function booking(BotConversation $chat, int $id): ?Reservation
    {
        return $this->bookings($chat)->firstWhere('id', $id);
    }

    private function say(BotConversation $chat, string $key, array $values = []): string
    {
        return __("bot.$key", $values, $chat->locale);
    }

    private function numbered(Collection $lines): string
    {
        return $lines->values()->map(fn (string $line, int $i) => "\n" . ($i + 1) . ". $line")->implode('');
    }

    private function siteName(Site $site, string $locale): string
    {
        return $locale === 'ar' ? $site->name_ar : $site->name_en;
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('messages.timezone'));
    }
}
