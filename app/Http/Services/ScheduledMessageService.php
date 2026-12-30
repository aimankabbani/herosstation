<?php

namespace App\Http\Services;

use App\Models\MessageLog;
use App\Models\MessageRule;
use App\Models\PhoneNumbers;
use Carbon\CarbonInterface;
use Illuminate\Support\Sleep;

class ScheduledMessageService
{
    public function __construct(private WevlixService $whatsapp)
    {
    }

    /**
     * Send every active rule that is due now.
     *
     * @return array{sent: int, failed: int, would_send: int}
     */
    public function run(CarbonInterface $now, bool $dryRun = false): array
    {
        $totals = ['sent' => 0, 'failed' => 0, 'would_send' => 0];

        foreach (MessageRule::where('active', true)->get() as $rule) {
            if (! $rule->template_id || ! $rule->isDue($now)) {
                continue;
            }

            $occasion = $rule->occasion($now);
            $customers = $rule->customersFor($now)->orderBy('id')->get()
                ->filter(fn (PhoneNumbers $c) => $this->phone($c) !== '')
                ->unique(fn (PhoneNumbers $c) => $this->phone($c));

            foreach ($customers as $customer) {
                if ($dryRun) {
                    $totals['would_send'] += $this->canSend($rule, $customer, $occasion) ? 1 : 0;
                    continue;
                }

                // Switching a rule off also stops a long run that is already going.
                if (! MessageRule::whereKey($rule->id)->where('active', true)->exists()) {
                    break;
                }

                $log = $this->claim($rule, $customer, $occasion);
                if (! $log) {
                    continue;
                }

                $result = $this->whatsapp->sendTemplate(
                    $customer->phone,
                    $rule->template_id,
                    WevlixService::valuesFor($customer, $rule->template_values ?? []),
                    $this->clientMessageId($log),
                );
                $sent = $result['accepted'];

                $log->update([
                    'status' => $sent ? MessageLog::SENT : MessageLog::FAILED,
                    'sent_at' => $sent ? now() : null,
                    'provider_message_id' => $result['message_id'],
                    'error' => $result['error'],
                ]);
                $totals[$sent ? 'sent' : 'failed']++;
                Sleep::for(100)->milliseconds();
            }
        }

        return $totals;
    }

    private function canSend(MessageRule $rule, PhoneNumbers $customer, string $occasion): bool
    {
        $log = $rule->logs()->where('phone', $this->phone($customer))->where('occasion', $occasion)->first();

        return ! $log || $this->canRetry($log);
    }

    private function canRetry(MessageLog $log): bool
    {
        return $log->status === MessageLog::FAILED && $log->attempts < config('messages.max_attempts');
    }

    /** Record the message before sending it, so that two runs can never send it twice. */
    private function claim(MessageRule $rule, PhoneNumbers $customer, string $occasion): ?MessageLog
    {
        $log = MessageLog::createOrFirst(
            ['message_rule_id' => $rule->id, 'phone' => $this->phone($customer), 'occasion' => $occasion],
            ['name' => $customer->name, 'status' => MessageLog::PENDING, 'attempts' => 1],
        );

        if ($log->wasRecentlyCreated) {
            return $log;
        }

        if (! $this->canRetry($log)) {
            return null;
        }

        $claimed = MessageLog::whereKey($log->id)
            ->where('status', MessageLog::FAILED)
            ->where('attempts', $log->attempts)
            ->update(['status' => MessageLog::PENDING, 'attempts' => $log->attempts + 1]);

        return $claimed ? $log->refresh() : null;
    }

    /** The same for every attempt, so a retry after a lost answer is not a second message. */
    private function clientMessageId(MessageLog $log): string
    {
        return 'birthday-' . sha1("$log->message_rule_id|$log->phone|$log->occasion|$log->created_at");
    }

    private function phone(PhoneNumbers $customer): string
    {
        return WevlixService::phone($customer->phone);
    }
}
