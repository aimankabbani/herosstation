<?php

namespace App\Console\Commands;

use App\Http\Services\WevlixService;
use Illuminate\Console\Command;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

class SendTestWhatsApp extends Command
{
    protected $signature = 'whatsapp:test
        {phone : Your own number with the country code, such as +963...}
        {template : The ID of an approved Wevlix template}
        {values?* : The values for the blanks in the template, in order}';

    protected $description = 'Send one real WhatsApp message to one number and show whether it was delivered';

    public function handle(WevlixService $wevlix): int
    {
        if (! $wevlix->hasKey()) {
            $this->error('WEVLIX_API_KEY is missing in .env. Add it, then run php artisan optimize:clear.');

            return self::FAILURE;
        }

        $phone = WevlixService::phone($this->argument('phone'));
        if (! preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
            $this->error('Write the number with + and the country code.');

            return self::FAILURE;
        }

        $result = $wevlix->sendTemplate($phone, $this->argument('template'), $this->argument('values'), 'test-' . Str::uuid());
        if (! $result['accepted']) {
            $this->error('Not sent. ' . $result['error']);

            return self::FAILURE;
        }

        $this->info("Wevlix accepted the message ({$result['message_id']}). Checking delivery...");

        for ($i = 0; $i < 12; $i++) {
            Sleep::for(5)->seconds();
            $message = $wevlix->status($result['message_id']);
            $status = $message['status'] ?? 'unknown';

            if (in_array($status, ['delivered', 'read'], true)) {
                if (($message['executionMode'] ?? 'live') !== 'live') {
                    $this->warn('Simulated only: this is a development key or a sandbox project, so no real message was sent.');

                    return self::FAILURE;
                }
                $this->info('Delivered.');

                return self::SUCCESS;
            }

            if ($status === 'failed') {
                $this->error('Not delivered. ' . trim(($message['failureCode'] ?? '') . ' ' . ($message['failureReason'] ?? '')));

                return self::FAILURE;
            }
        }

        $this->warn("Not delivered yet (status: $status). Look at Messaging > Message Logs in Wevlix before trying again.");

        return self::FAILURE;
    }
}
