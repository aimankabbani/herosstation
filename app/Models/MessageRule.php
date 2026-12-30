<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class MessageRule extends Model
{
    public const BEFORE = 'before';
    public const ON_DAY = 'on_day';
    public const AFTER = 'after';

    protected $fillable = ['name', 'timing', 'days', 'send_time', 'site_id', 'message', 'active'];

    protected $casts = [
        'days' => 'integer',
        'active' => 'boolean',
    ];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function logs()
    {
        return $this->hasMany(MessageLog::class);
    }

    /** Customers only have a site once the customer sign-up pages are installed. */
    public static function canFilterBySite(): bool
    {
        return Schema::hasColumn('phone_numbers', 'site_id');
    }

    /** The birthday this rule is about when it runs on the given day. */
    public function birthdayFor(CarbonInterface $today): CarbonInterface
    {
        return match ($this->timing) {
            self::BEFORE => $today->copy()->startOfDay()->addDays($this->days),
            self::AFTER => $today->copy()->startOfDay()->subDays($this->days),
            default => $today->copy()->startOfDay(),
        };
    }

    public function customersFor(CarbonInterface $today): Builder
    {
        $birthday = $this->birthdayFor($today);

        $query = PhoneNumbers::query()
            ->whereNotNull('date_of_birth')
            ->where(function (Builder $q) use ($birthday) {
                $q->where(fn (Builder $q) => $q
                    ->whereMonth('date_of_birth', $birthday->month)
                    ->whereDay('date_of_birth', $birthday->day));

                // People born on 29 February are greeted on 28 February in other years.
                if ($birthday->month === 2 && $birthday->day === 28 && ! $birthday->isLeapYear()) {
                    $q->orWhere(fn (Builder $q) => $q
                        ->whereMonth('date_of_birth', 2)
                        ->whereDay('date_of_birth', 29));
                }
            });

        if ($this->site_id) {
            self::canFilterBySite()
                ? $query->where('site_id', $this->site_id)
                : $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /** True from the sending time until the catch-up period ends, on the same day. */
    public function isDue(CarbonInterface $now): bool
    {
        $start = $now->copy()->setTimeFromTimeString($this->send_time);

        return $now->gte($start) && $now->lt($start->copy()->addHours(config('messages.catch_up_hours')));
    }

    public function textFor(PhoneNumbers $customer): string
    {
        return trim(str_replace('{name}', trim((string) $customer->name), $this->message));
    }

    public function timingLabel(): string
    {
        $days = $this->days . ' ' . ($this->days === 1 ? 'day' : 'days');

        return match ($this->timing) {
            self::BEFORE => "$days before birthday",
            self::AFTER => "$days after birthday",
            default => 'On the birthday',
        };
    }
}
