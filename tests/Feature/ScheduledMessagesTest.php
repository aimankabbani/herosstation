<?php

namespace Tests\Feature;

use App\Filament\Resources\MessageRuleResource\Pages\CreateMessageRule;
use App\Filament\Resources\MessageRuleResource\Pages\EditMessageRule;
use App\Http\Services\NabdaService;
use App\Models\MessageLog;
use App\Models\MessageRule;
use App\Models\PhoneNumbers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduledMessagesTest extends TestCase
{
    use DatabaseTransactions;

    /** @var object records messages instead of sending them */
    private object $whatsapp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->whatsapp = new class extends NabdaService {
            public array $messages = [];
            public bool $works = true;

            public function __construct()
            {
            }

            public function sendMessage($to, $message)
            {
                $this->messages[] = [$to, $message];

                return $this->works ? new \stdClass() : null;
            }
        };
        $this->app->instance(NabdaService::class, $this->whatsapp);

        MessageRule::query()->delete();
        PhoneNumbers::query()->delete();
        config(['messages.enabled' => true, 'messages.timezone' => 'Asia/Damascus']);
        $this->at('2027-03-10 10:00');
    }

    private function at(string $time): void
    {
        Carbon::setTestNow(Carbon::parse($time, 'Asia/Damascus'));
    }

    private function customer(?string $birthday, string $phone = '+963900000001', int $hall = 1): PhoneNumbers
    {
        return PhoneNumbers::create([
            'name' => 'Test Person', 'phone' => $phone, 'hall_id' => $hall, 'date_of_birth' => $birthday,
        ]);
    }

    private function rule(string $timing, int $days = 0, array $extra = []): MessageRule
    {
        return MessageRule::create($extra + [
            'name' => "$timing $days", 'timing' => $timing, 'days' => $days,
            'send_time' => '10:00', 'message' => "$timing $days {name}", 'active' => true,
        ]);
    }

    private function runMessages(): array
    {
        $this->artisan('messages:send-scheduled')->assertSuccessful();

        return array_column($this->whatsapp->messages, 1);
    }

    public function test_each_rule_sends_its_own_text_on_the_right_day(): void
    {
        $this->rule('before', 7);
        $this->rule('before', 5);
        $this->rule('on_day');
        $this->rule('after', 2);
        $this->customer('1990-03-17');

        foreach (range(9, 20) as $day) {
            $this->at("2027-03-$day 10:00");
            $this->runMessages();
        }

        $this->assertSame([
            ['+963900000001', 'before 7 Test Person'],
            ['+963900000001', 'before 5 Test Person'],
            ['+963900000001', 'on_day 0 Test Person'],
            ['+963900000001', 'after 2 Test Person'],
        ], $this->whatsapp->messages);
    }

    public function test_it_works_across_the_new_year(): void
    {
        $this->rule('before', 7);
        $this->customer('1990-01-03');
        $this->at('2026-12-27 10:00');

        $this->assertCount(1, $this->runMessages());
    }

    public function test_it_sends_once_a_year_and_once_per_phone(): void
    {
        $this->rule('on_day');
        $this->customer('1990-03-10');
        $this->customer('1990-03-10', '+963900000001', 2);
        $this->customer('1990-03-10', '+9630900000001', 3);
        $this->customer(null, '+963900000002');

        $this->runMessages();
        $this->assertCount(1, $this->runMessages());

        $this->at('2028-03-10 10:00');
        $this->assertCount(2, $this->runMessages());
    }

    public function test_it_waits_for_the_time_and_does_not_send_very_late(): void
    {
        $this->rule('on_day');
        $this->customer('1990-03-10');

        $this->at('2027-03-10 09:59');
        $this->assertCount(0, $this->runMessages());
        $this->at('2027-03-10 13:00');
        $this->assertCount(0, $this->runMessages());
        $this->at('2027-03-10 12:59');
        $this->assertCount(1, $this->runMessages());
    }

    public function test_the_day_follows_local_time_not_utc(): void
    {
        $this->rule('on_day', 0, ['send_time' => '00:30']);
        $this->customer('1990-03-10');
        $this->at('2027-03-10 00:30'); // still 9 March in UTC

        $this->assertCount(1, $this->runMessages());
    }

    public function test_29_february_is_greeted_every_year(): void
    {
        $this->rule('on_day');
        $this->customer('1996-02-29');

        $this->at('2027-02-28 10:00');
        $this->assertCount(1, $this->runMessages());
        $this->at('2028-02-28 10:00');
        $this->assertCount(1, $this->runMessages());
        $this->at('2028-02-29 10:00');
        $this->assertCount(2, $this->runMessages());
    }

    public function test_failed_messages_are_tried_three_times(): void
    {
        $this->rule('on_day');
        $this->customer('1990-03-10');
        $this->whatsapp->works = false;

        foreach (range(1, 5) as $_) {
            $this->runMessages();
        }

        $this->assertCount(3, $this->whatsapp->messages);
        $this->assertSame(MessageLog::FAILED, MessageLog::first()->status);
    }

    public function test_nothing_is_sent_when_off_inactive_or_dry_run(): void
    {
        $rule = $this->rule('on_day');
        $this->customer('1990-03-10');

        $this->artisan('messages:send-scheduled --dry-run')->expectsOutput('Would send: 1');
        config(['messages.enabled' => false]);
        $this->assertCount(0, $this->runMessages());
        config(['messages.enabled' => true]);
        $rule->update(['active' => false]);
        $this->assertCount(0, $this->runMessages());
        $this->assertSame(0, MessageLog::count());
    }

    public function test_a_site_rule_never_reaches_other_customers(): void
    {
        $site = \App\Models\Site::firstOrCreate(['slug' => 'test-site'], ['name_en' => 'Test', 'name_ar' => 'Test']);
        $this->rule('on_day', 0, ['site_id' => $site->id]);
        $this->customer('1990-03-10');

        $this->assertCount(0, $this->runMessages());
    }

    public function test_a_customer_from_the_form_gets_that_sites_message(): void
    {
        $site = \App\Models\Site::create(['slug' => 'rule-site', 'name_en' => 'Rule site', 'name_ar' => 'Rule site']);
        $other = \App\Models\Site::create(['slug' => 'other-site', 'name_en' => 'Other site', 'name_ar' => 'Other site']);
        app(\App\Http\Services\PhoneNumberService::class)->create([
            'name' => 'Form Person', 'gender' => 'male', 'phone' => '900000009', 'country_code' => '+963',
            'dob' => '1990-03-10', 'job' => 'student', 'feedback' => 'good',
        ], $site);
        $this->rule('on_day', 0, ['site_id' => $site->id, 'message' => 'Right site {name}']);
        $this->rule('on_day', 0, ['site_id' => $other->id, 'message' => 'Wrong site']);

        $this->assertSame(['Right site Form Person'], $this->runMessages());
    }

    public function test_admin_can_create_and_edit_rules(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(CreateMessageRule::class)
            ->fillForm(['name' => 'Week', 'timing' => 'before', 'days' => 0, 'send_time' => '10:00', 'message' => 'Hi'])
            ->call('create')
            ->assertHasFormErrors(['days'])
            ->fillForm(['days' => 7])
            ->call('create')
            ->assertHasNoFormErrors();

        $rule = MessageRule::sole();
        $this->assertFalse($rule->active);
        $this->assertSame(7, $rule->days);

        Livewire::test(EditMessageRule::class, ['record' => $rule->id])
            ->fillForm(['timing' => 'on_day'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('On the birthday', $rule->refresh()->timingLabel());

        $this->get('/admin/message-rules')->assertOk()->assertSee('Week');
        $this->get('/admin/message-logs')->assertOk();
    }
}
