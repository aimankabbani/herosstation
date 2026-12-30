<?php

namespace App\Models;

use App\Http\Services\WevlixService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Who gets a WhatsApp message (conditions), when (based_on, timing, days, send_on, send_time) and which one.
 */
class MessageRule extends Model
{
    // What the sending day is counted from.
    public const BIRTHDAY = 'birthday';
    public const SIGN_UP = 'sign_up';
    public const DATE = 'date';

    public const BEFORE = 'before';
    public const ON_DAY = 'on_day';
    public const AFTER = 'after';

    /** Conditions with a list of allowed answers => the customer column. */
    private const LISTS = ['sites' => 'site_id', 'genders' => 'gender', 'jobs' => 'job', 'feedback' => 'feedback'];

    /** Conditions that look for a piece of text => the customer column. */
    private const TEXTS = ['name' => 'name', 'phone' => 'phone', 'job_other' => 'job_other', 'feedback_note' => 'feedback_note'];

    protected $fillable = [
        'name', 'based_on', 'timing', 'days', 'send_on', 'send_time', 'conditions',
        'message', 'template_id', 'template_values', 'active',
    ];

    protected $attributes = ['based_on' => self::BIRTHDAY];

    protected $casts = [
        'days' => 'integer',
        'active' => 'boolean',
        'conditions' => 'array',
        'template_values' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (MessageRule $rule) {
            $rule->conditions = self::cleanConditions($rule->conditions ?? []);
            $rule->send_time ??= '10:00';

            if ($rule->based_on === self::DATE) {
                $rule->timing = self::ON_DAY;
            } else {
                $rule->send_on = null;
            }
        });
    }

    public function logs()
    {
        return $this->hasMany(MessageLog::class);
    }

    /** Drop everything that was left empty, in a fixed order, so equal conditions are stored the same way. */
    public static function cleanConditions(array $conditions): array
    {
        $conditions = array_filter($conditions, fn ($value) => filled($value));
        foreach ($conditions as $key => $value) {
            if (is_array($value)) {
                $value = $key === 'sites' ? array_map('intval', $value) : $value;
                sort($value);
                $conditions[$key] = array_values($value);
            } elseif (in_array($key, ['age_from', 'age_to', 'visits_from'], true)) {
                $conditions[$key] = (int) $value;
            }
        }
        ksort($conditions);

        return $conditions;
    }

    /** Everyone who meets the conditions, whatever the day. */
    public function audience(CarbonInterface $now): Builder
    {
        $conditions = self::cleanConditions($this->conditions ?? []);
        $query = PhoneNumbers::query();

        foreach (self::LISTS as $key => $column) {
            $query->when($conditions[$key] ?? null, fn (Builder $q, array $values) => $q->whereIn($column, $values));
        }
        foreach (self::TEXTS as $key => $column) {
            $query->when($conditions[$key] ?? null, fn (Builder $q, string $text) => $q
                ->where($column, 'like', '%' . addcslashes($text, '%_\\') . '%'));
        }

        if (isset($conditions['age_from'])) {
            $query->where('date_of_birth', '<=', $now->copy()->subYearsNoOverflow($conditions['age_from'])->toDateString());
        }
        if (isset($conditions['age_to'])) {
            $query->where('date_of_birth', '>', $now->copy()->subYearsNoOverflow($conditions['age_to'] + 1)->toDateString());
        }
        if (isset($conditions['visits_from'])) {
            $query->where('occurrence_count', '>=', $conditions['visits_from']);
        }
        if (isset($conditions['signed_up_from'])) {
            $query->where('created_at', '>=', self::startOfDay($conditions['signed_up_from'], $now));
        }
        if (isset($conditions['signed_up_until'])) {
            $query->where('created_at', '<', self::startOfDay($conditions['signed_up_until'], $now)->addDay());
        }

        return $query;
    }

    /** The people of the audience whose turn it is at the given moment. */
    public function customersFor(CarbonInterface $now): Builder
    {
        $query = $this->audience($now);

        if ($this->based_on === self::DATE) {
            return $this->send_on === $now->toDateString() ? $query : $query->whereRaw('1 = 0');
        }

        if ($this->sendsRightAway()) {
            return $query->where('created_at', '>=', $now->copy()->subHours(config('messages.catch_up_hours'))->utc());
        }

        $day = $this->dayFor($now);

        if ($this->based_on === self::SIGN_UP) {
            return $query
                ->where('created_at', '>=', $day->copy()->utc())
                ->where('created_at', '<', $day->copy()->addDay()->utc());
        }

        return $query
            ->whereNotNull('date_of_birth')
            ->where(function (Builder $q) use ($day) {
                $q->where(fn (Builder $q) => $q
                    ->whereMonth('date_of_birth', $day->month)
                    ->whereDay('date_of_birth', $day->day));

                // People born on 29 February are greeted on 28 February in other years.
                if ($day->month === 2 && $day->day === 28 && ! $day->isLeapYear()) {
                    $q->orWhere(fn (Builder $q) => $q
                        ->whereMonth('date_of_birth', 2)
                        ->whereDay('date_of_birth', 29));
                }
            });
    }

    /** How many different phone numbers a query reaches. */
    public static function countPeople(Builder $query): int
    {
        return $query->pluck('phone')
            ->map(fn (?string $phone) => WevlixService::phone($phone))
            ->filter()
            ->unique()
            ->count();
    }

    /** A birthday comes back every year. Every other rule writes to each person once, ever. */
    public function occasion(CarbonInterface $now): string
    {
        return $this->based_on === self::BIRTHDAY ? $this->dayFor($now)->toDateString() : 'once';
    }

    /** True from the sending time until the catch-up period ends, on the same day. */
    public function isDue(CarbonInterface $now): bool
    {
        if ($this->sendsRightAway()) {
            return true;
        }

        if ($this->based_on === self::DATE && $this->send_on !== $now->toDateString()) {
            return false;
        }

        $start = $now->copy()->setTimeFromTimeString($this->send_time);

        return $now->gte($start) && $now->lt($start->copy()->addHours(config('messages.catch_up_hours')));
    }

    public function sendsRightAway(): bool
    {
        return $this->based_on === self::SIGN_UP && $this->timing === self::ON_DAY;
    }

    public function timingLabel(): string
    {
        if ($this->based_on === self::DATE) {
            return "Once, on $this->send_on";
        }
        if ($this->sendsRightAway()) {
            return 'Right after signing up';
        }

        $event = $this->based_on === self::SIGN_UP ? 'signing up' : 'birthday';
        $days = $this->days . ' ' . ($this->days === 1 ? 'day' : 'days');

        return match ($this->timing) {
            self::BEFORE => "$days before $event",
            self::AFTER => "$days after $event",
            default => 'On the birthday',
        };
    }

    /** The conditions in words, for the admin. */
    public function conditionsLabel(): string
    {
        $c = self::cleanConditions($this->conditions ?? []);
        $names = fn (array $values, string $key) => implode(' or ', array_map(fn ($v) => __("translate.$key.$v"), $values));
        $range = fn (string $label, $from, $to) => $from !== null && $to !== null
            ? "$label $from to $to"
            : ($from !== null ? "$label from $from" : ($to !== null ? "$label up to $to" : null));

        $sites = isset($c['sites'])
            ? Site::whereIn('id', $c['sites'])->get()->map(fn (Site $s) => $s->name_en ?: $s->name_ar)->implode(' or ')
            : null;

        return implode(', ', array_filter([
            isset($c['sites']) ? ($sites ?: 'Deleted site') : null,
            isset($c['genders']) ? implode(' or ', array_map(fn ($v) => __("translate.$v"), $c['genders'])) : null,
            isset($c['jobs']) ? $names($c['jobs'], 'jobs') : null,
            isset($c['feedback']) ? 'feedback ' . $names($c['feedback'], 'feedback_options') : null,
            $range('age', $c['age_from'] ?? null, $c['age_to'] ?? null),
            $range('signed up', $c['signed_up_from'] ?? null, $c['signed_up_until'] ?? null),
            isset($c['visits_from']) ? "at least {$c['visits_from']} visits" : null,
            isset($c['name']) ? "name has \"{$c['name']}\"" : null,
            isset($c['phone']) ? "phone has \"{$c['phone']}\"" : null,
            isset($c['job_other']) ? "other job has \"{$c['job_other']}\"" : null,
            isset($c['feedback_note']) ? "feedback note has \"{$c['feedback_note']}\"" : null,
        ])) ?: 'Everyone';
    }

    /** What switching this on means, for the admin. */
    public function reachLabel(CarbonInterface $now): string
    {
        $people = self::countPeople($this->audience($now));
        $cost = number_format($people * config('messages.price'), 2);
        $price = number_format(config('messages.price'), 2);

        $text = $people === 1 ? '1 customer matches now.' : "$people customers match now.";
        $text .= " If all of them get it, that costs about \$$cost (estimated \$$price each).";

        return $text . match ($this->based_on) {
            self::DATE => ' Each person gets it once, on the chosen date.',
            self::SIGN_UP => ' It goes to each person once, when their day comes. People who signed up longer ago do not get it.',
            default => ' It goes to each person once a year, around their own birthday. Customers with no date of birth do not get it.',
        };
    }

    /** The birthday or sign-up day this rule is about when it runs on the given day. */
    private function dayFor(CarbonInterface $now): CarbonInterface
    {
        $today = $now->copy()->startOfDay();

        return match ($this->timing) {
            self::BEFORE => $today->addDays($this->days),
            self::AFTER => $today->subDays($this->days),
            default => $today,
        };
    }

    /** Dates are typed in local time, while the database keeps UTC. */
    private static function startOfDay(string $date, CarbonInterface $now): CarbonInterface
    {
        return Carbon::parse($date, $now->getTimezone())->startOfDay()->utc();
    }
}
