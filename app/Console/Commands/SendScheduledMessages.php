<?php

namespace App\Console\Commands;

use App\Http\Services\ScheduledMessageService;
use Illuminate\Console\Command;

class SendScheduledMessages extends Command
{
    protected $signature = 'messages:send-scheduled {--dry-run : Count the messages that are due without sending them}';

    protected $description = 'Send the birthday WhatsApp messages that are due now';

    public function handle(ScheduledMessageService $messages): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! config('messages.enabled')) {
            $this->warn('Scheduled messages are off. Set SCHEDULED_MESSAGES_ENABLED=true to turn them on.');

            return self::SUCCESS;
        }

        $totals = $messages->run(now(config('messages.timezone')), $dryRun);

        $this->info($dryRun
            ? "Would send: {$totals['would_send']}"
            : "Sent: {$totals['sent']}, failed: {$totals['failed']}");

        return self::SUCCESS;
    }
}
