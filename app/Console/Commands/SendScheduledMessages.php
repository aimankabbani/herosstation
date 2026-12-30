<?php

namespace App\Console\Commands;

use App\Http\Services\ScheduledMessageService;
use App\Http\Services\WevlixService;
use Illuminate\Console\Command;

class SendScheduledMessages extends Command
{
    protected $signature = 'messages:send-scheduled {--dry-run : Count the messages that are due without sending them}';

    protected $description = 'Send the WhatsApp messages of every active rule that is due now';

    public function handle(ScheduledMessageService $messages, WevlixService $wevlix): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! config('messages.enabled')) {
            $this->warn('Scheduled messages are off. Set SCHEDULED_MESSAGES_ENABLED=true to turn them on.');

            return self::SUCCESS;
        }

        if (! $dryRun && ! $wevlix->canSendToCustomers()) {
            $this->warn('WhatsApp sending is off. Set WEVLIX_API_KEY and WEVLIX_SENDING_ENABLED=true to turn it on.');

            return self::SUCCESS;
        }

        $totals = $messages->run(now(config('messages.timezone')), $dryRun);

        $this->info($dryRun
            ? "Would send: {$totals['would_send']}"
            : "Sent: {$totals['sent']}, failed: {$totals['failed']}");

        return self::SUCCESS;
    }
}
