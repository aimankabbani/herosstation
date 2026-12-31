<?php

namespace App\Console\Commands;

use App\Http\Services\WevlixService;
use Illuminate\Console\Command;

/**
 * Wevlix documents the address of its inbox but not the fields in the answer, and the bot
 * needs them to read customer replies. This prints the field names without what they hold.
 */
class ShowWevlixInboxFormat extends Command
{
    protected $signature = 'whatsapp:inbox-format';

    protected $description = 'Show the field names of the Wevlix inbox, without names, numbers or messages. Sends nothing';

    public function handle(WevlixService $wevlix): int
    {
        if (! $wevlix->hasKey()) {
            $this->error('WEVLIX_API_KEY is missing in .env. Add it, then run php artisan optimize:clear.');

            return self::FAILURE;
        }

        $list = $wevlix->read('/v1/conversations', ['limit' => 1, 'channel' => 'whatsapp']);
        $this->line('Conversations: ' . json_encode(self::shape($list['body']), JSON_PRETTY_PRINT));
        if (! $list['ok']) {
            $this->error("Wevlix answered with HTTP {$list['status']}.");

            return self::FAILURE;
        }

        $id = $this->findId($list['body']);
        if (! $id) {
            $this->warn('No conversation found. Send a WhatsApp message to your Wevlix number from your own phone, then run this again.');

            return self::FAILURE;
        }

        $messages = $wevlix->read('/v1/conversations/' . rawurlencode($id) . '/messages', ['limit' => 5]);
        $this->line('Messages: ' . json_encode(self::shape($messages['body']), JSON_PRETTY_PRINT));

        return $messages['ok'] ? self::SUCCESS : self::FAILURE;
    }

    /** Field names and kinds of value only. Of a list, its first entry. */
    public static function shape(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_is_list($value)
                ? array_map(self::shape(...), array_slice($value, 0, 1))
                : array_map(self::shape(...), $value);
        }

        return is_string($value) && preg_match('/^\d{4}-\d\d-\d\dT/', $value) ? 'date and time' : get_debug_type($value);
    }

    /** The id of the first conversation, wherever the list is in the answer. */
    private function findId(mixed $value): ?string
    {
        if (! is_array($value)) {
            return null;
        }
        if (array_is_list($value) && is_array($value[0] ?? null)) {
            $id = $value[0]['conversationId'] ?? $value[0]['id'] ?? null;

            return is_string($id) ? $id : null;
        }
        foreach ($value as $item) {
            if ($id = $this->findId($item)) {
                return $id;
            }
        }

        return null;
    }
}
