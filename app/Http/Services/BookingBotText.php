<?php

namespace App\Http\Services;

use Carbon\CarbonImmutable;

/** Reads what a customer typed, in Arabic or English. */
class BookingBotText
{
    /** Whole words or phrases, already in the spelling clean() gives. The first match wins. */
    private const INTENTS = [
        'staff' => ['0', 'موظف', 'انسان', 'فريق', 'فريقكم', 'خدمه العملاء', 'التحدث مع', 'احكي مع', 'staff', 'team', 'human', 'agent', 'talk to', 'speak to', 'call me'],
        'menu' => ['القائمه', 'قائمه', 'menu', 'start'],
        'cancel' => ['3', 'الغاء', 'الغي', 'الغ', 'كنسل', 'cancel', 'cancelling'],
        'change' => ['2', 'تعديل', 'تغيير', 'اعدل', 'اغير', 'عدل', 'غير', 'تاجيل', 'نقل', 'change', 'move', 'reschedule', 'edit', 'postpone'],
        'prices' => ['4', 'سعر', 'السعر', 'اسعار', 'الاسعار', 'بكم', 'كم سعر', 'قديش', 'تكلفه', 'price', 'prices', 'cost', 'how much'],
        'hours' => ['5', 'دوام', 'الدوام', 'اوقات', 'ساعات', 'تفتحوا', 'تفتحون', 'مفتوح', 'تسكروا', 'تغلقون', 'hours', 'open', 'opening', 'close', 'closing'],
        'status' => ['1', 'حجزي', 'الحجز', 'حجز', 'موعدي', 'تاكيد', 'مؤكد', 'booking', 'reservation', 'confirmed', 'status'],
        'thanks' => ['شكرا', 'يسلمو', 'مشكور', 'thanks', 'thank you', 'thx'],
    ];

    private const YES = ['1', 'نعم', 'اي', 'ايوه', 'ايوا', 'اكيد', 'yes', 'y', 'yeah', 'ok'];

    /** One spelling: lower case, western digits, plain Arabic letters, no punctuation around words. */
    public static function clean(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = strtr($text, array_combine(
            preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹أإآىة', -1, PREG_SPLIT_NO_EMPTY),
            [...range(0, 9), ...range(0, 9), 'ا', 'ا', 'ا', 'ي', 'ه'],
        ));
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0640}\x{200E}\x{200F}]/u', '', $text);
        $text = preg_replace('/[^\p{L}\p{N}\/:.\-\s]/u', ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text), ' .-:/');
    }

    public static function intent(string $clean): ?string
    {
        foreach (self::INTENTS as $intent => $phrases) {
            foreach ($phrases as $phrase) {
                // A menu number counts only when it is the whole message.
                if ($clean === $phrase || (! ctype_digit($phrase) && self::has($clean, $phrase))) {
                    return $intent;
                }
            }
        }

        return null;
    }

    public static function isYes(string $clean): bool
    {
        return in_array(explode(' ', $clean)[0], self::YES, true);
    }

    public static function has(string $clean, string $phrase): bool
    {
        return $phrase !== '' && preg_match('/(?<!\p{L})' . preg_quote($phrase, '/') . '(?!\p{L})/u', $clean) === 1;
    }

    /** The language of a message, or null when it has no letters. */
    public static function locale(string $text): ?string
    {
        return match (true) {
            preg_match('/\p{Arabic}/u', $text) === 1 && preg_match('/\p{L}/u', $text) === 1 => 'ar',
            preg_match('/[a-z]/i', $text) === 1 => 'en',
            default => null,
        };
    }

    /** A date from today on, or null. Day comes before month. */
    public static function date(string $clean, CarbonImmutable $now): ?string
    {
        $today = $now->startOfDay();
        foreach (['اليوم' => 0, 'today' => 0, 'غدا' => 1, 'بكرا' => 1, 'بكره' => 1, 'tomorrow' => 1] as $word => $days) {
            if (self::has($clean, $word)) {
                return $today->addDays($days)->toDateString();
            }
        }

        if (preg_match('/(?<!\d)(\d{4})[\/.\-](\d{1,2})[\/.\-](\d{1,2})(?!\d)/', $clean, $m)) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/(?<!\d)(\d{1,2})[\/.\-](\d{1,2})(?:[\/.\-](\d{4}))?(?![\d\/.\-])/', $clean, $m)) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) ($m[3] ?? 0)];
            if (! $year) {
                $year = $today->year;
                if (checkdate($month, $day, $year) && $today->setDate($year, $month, $day)->lt($today)) {
                    $year++;
                }
            }
        } else {
            return null;
        }

        if (! checkdate($month, $day, $year)) {
            return null;
        }
        $date = $today->setDate($year, $month, $day);

        return $date->gte($today) && $date->lte($today->addYear()) ? $date->toDateString() : null;
    }

    /** A time as HH:MM, or null. A bare "5" could be morning or evening, so it is not accepted. */
    public static function time(string $clean): ?string
    {
        if (! preg_match('/^\D*?(\d{1,2})(?::(\d{2}))?\s*(.*)$/u', $clean, $m)) {
            return null;
        }
        [$hour, $minute, $rest] = [(int) $m[1], (int) ($m[2] ?? 0), $m[3] ?? ''];
        $pm = preg_match('/^(pm|p\.m|م|مساء|المساء|المسا|ليلا|عصرا|ظهرا)(?!\p{L})/u', $rest) === 1;
        $am = preg_match('/^(am|a\.m|ص|صباحا|الصبح)(?!\p{L})/u', $rest) === 1;

        if ($hour > 23 || $minute > 59 || preg_match('/^[\d:\/.\-]/', $rest)) {
            return null;
        }
        if ($am || $pm) {
            if ($hour > 12) {
                return $pm ? sprintf('%02d:%02d', $hour, $minute) : null;
            }
            if ($hour === 0) {
                return null;
            }
            // 12 at night is midnight, which belongs to another day, so ask again.
            if ($hour === 12 && preg_match('/^ليلا/u', $rest)) {
                return null;
            }
            $hour = $hour % 12 + ($pm ? 12 : 0);
        } elseif ($hour >= 1 && $hour <= 12 && ! str_starts_with($m[1], '0')) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }
}
