<?php

namespace App\Http\Services;

use App\Models\PhoneNumbers;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sends WhatsApp messages through Wevlix (https://docs.wevlix.com).
 *
 * WhatsApp only lets a business write first with a template that was approved beforehand,
 * so a message is a template id plus the values for its {{1}}, {{2}}, ... placeholders.
 */
class WevlixService
{
    /** Messages to customers need both the key and the switch, so a copy of the site never sends by accident. */
    public function canSendToCustomers(): bool
    {
        return $this->hasKey() && config('services.wevlix.sending');
    }

    public function hasKey(): bool
    {
        return filled(config('services.wevlix.key'));
    }

    /**
     * Ask Wevlix to send one template message. "accepted" means queued, not yet delivered.
     *
     * @param  string  $clientMessageId  the same id is used when a message is retried, so it cannot go out twice
     * @return array{accepted: bool, message_id: ?string, error: ?string}
     */
    public function sendTemplate(string $phone, string $templateId, array $values, string $clientMessageId): array
    {
        $body = ['to' => self::phone($phone), 'templateId' => $templateId, 'clientMessageId' => $clientMessageId];
        if ($values) {
            $body['variables'] = array_values($values);
        }

        return $this->send('/v1/messages/template', $body);
    }

    /**
     * Send free text. WhatsApp only allows it within 24 hours of the customer's last message.
     *
     * @return array{accepted: bool, message_id: ?string, error: ?string}
     */
    public function sendText(string $phone, string $text, string $clientMessageId): array
    {
        return $this->send('/v1/messages/text', [
            'to' => self::phone($phone), 'text' => $text, 'clientMessageId' => $clientMessageId,
        ]);
    }

    /** @return array{accepted: bool, message_id: ?string, error: ?string} */
    private function send(string $path, array $body): array
    {
        $clientMessageId = $body['clientMessageId'];

        try {
            $response = $this->request()->post($path, $body);
        } catch (\Throwable $e) {
            Log::warning('Wevlix could not be reached', ['id' => $clientMessageId, 'exception' => $e::class]);

            return ['accepted' => false, 'message_id' => null, 'error' => 'Could not reach Wevlix'];
        }

        $messageId = $response->json('data.messageId');
        if ($response->successful() && is_string($messageId)) {
            return ['accepted' => true, 'message_id' => $messageId, 'error' => null];
        }

        $reason = $response->json('error.message');
        $error = Str::limit('HTTP ' . $response->status() . (is_string($reason) ? ": $reason" : ''), 250);
        Log::warning('Wevlix refused a message', ['id' => $clientMessageId, 'status' => $response->status()]);

        return ['accepted' => false, 'message_id' => null, 'error' => $error];
    }

    /** The delivery state of an earlier message, or null when it cannot be read. */
    public function status(string $messageId): ?array
    {
        try {
            $response = $this->request()->get("/v1/messages/$messageId");
        } catch (\Throwable) {
            return null;
        }

        return $response->successful() ? $response->json('data') : null;
    }

    /** @return array{ok: bool, status: int, body: mixed} */
    public function read(string $path, array $query = []): array
    {
        try {
            $response = $this->request()->get($path, $query);
        } catch (\Throwable) {
            return ['ok' => false, 'status' => 0, 'body' => null];
        }

        return ['ok' => $response->successful(), 'status' => $response->status(), 'body' => $response->json()];
    }

    /**
     * Send one template to many customers, once per phone number.
     *
     * @return array{accepted: int, failed: int, error: ?string}
     */
    public function sendBulk(Collection $customers, string $templateId, array $values): array
    {
        $totals = ['accepted' => 0, 'failed' => 0, 'error' => null];
        $batch = (string) Str::uuid();

        $customers = $customers
            ->filter(fn (PhoneNumbers $c) => self::phone($c->phone) !== '')
            ->unique(fn (PhoneNumbers $c) => self::phone($c->phone));

        foreach ($customers as $customer) {
            $result = $this->sendTemplate(
                $customer->phone, $templateId, self::valuesFor($customer, $values), "bulk-$batch-{$customer->id}"
            );
            $totals[$result['accepted'] ? 'accepted' : 'failed']++;
            $totals['error'] ??= $result['error'];
            usleep(100000);
        }

        return $totals;
    }

    /** Put the customer's name in place of {name}. WhatsApp refuses line breaks and long gaps in values. */
    public static function valuesFor(PhoneNumbers $customer, array $values): array
    {
        return array_map(
            fn ($value) => Str::squish(str_replace('{name}', (string) $customer->name, (string) $value)),
            array_values($values)
        );
    }

    /** One spelling per number: no spaces, and no 0 after +963. */
    public static function phone(?string $phone): string
    {
        $phone = str_replace(' ', '', (string) $phone);

        return str_starts_with($phone, '+9630') ? '+963' . substr($phone, 5) : $phone;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(config('services.wevlix.url'))
            ->withHeaders(['X-API-Key' => (string) config('services.wevlix.key')])
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15);
    }
}
