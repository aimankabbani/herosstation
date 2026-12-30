<?php

namespace Tests\Feature;

use App\Filament\Resources\MessageRuleResource\Pages\CreateMessageRule;
use App\Filament\Resources\MessageRuleResource\Pages\EditMessageRule;
use App\Filament\Resources\MessageRuleResource\Pages\ListMessageRules;
use App\Filament\Resources\PhoneNumbersResource\Pages\ListPhoneNumbers;
use App\Models\MessageLog;
use App\Models\MessageRule;
use App\Models\PhoneNumbers;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduledMessagesTest extends TestCase
{
    use DatabaseTransactions;

    private const TEMPLATE = '9d095bb0-c342-4a3c-8397-a09d646ccffd';

    /** What the fake Wevlix answers; nothing leaves the machine. */
    private int $status = 202;

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        Http::preventStrayRequests();
        Http::fake(['https://api.wevlix.com/v1/messages/template' => fn () => $this->status === 202
            ? Http::response(['success' => true, 'data' => ['messageId' => 'msg-1', 'status' => 'queued']], 202)
            : Http::response(['success' => false, 'error' => ['message' => 'Not allowed']], $this->status)]);
        config(['services.wevlix.key' => 'test-key', 'services.wevlix.sending' => true]);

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
            'send_time' => '10:00', 'message' => '', 'active' => true,
            'template_id' => self::TEMPLATE, 'template_values' => ["$timing $days {name}"],
        ]);
    }

    /** @return array<array{string, string}> phone and first value of every request so far */
    private function sent(): array
    {
        return Http::recorded()->map(fn ($pair) => [$pair[0]['to'], $pair[0]['variables'][0] ?? ''])->values()->all();
    }

    private function runMessages(): array
    {
        $this->artisan('messages:send-scheduled')->assertSuccessful();

        return array_column($this->sent(), 1);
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
        ], $this->sent());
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
        $this->status = 403;

        foreach (range(1, 5) as $_) {
            $this->runMessages();
        }

        $this->assertCount(3, $this->sent());
        $this->assertSame(MessageLog::FAILED, MessageLog::first()->status);
        $this->assertSame('HTTP 403: Not allowed', MessageLog::first()->error);
        $ids = Http::recorded()->map(fn ($pair) => $pair[0]['clientMessageId'])->unique();
        $this->assertCount(1, $ids, 'a retry must reuse its id');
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
        $this->rule('on_day', 0, ['conditions' => ['sites' => [$site->id]]]);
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
        $this->rule('on_day', 0, ['conditions' => ['sites' => [$site->id]], 'template_values' => ['Right site {name}']]);
        $this->rule('on_day', 0, ['conditions' => ['sites' => [$other->id]], 'template_values' => ['Wrong site']]);

        $this->assertSame(['Right site Form Person'], $this->runMessages());
    }

    /** @return array<string> names of the customers that match the conditions */
    private function matching(array $conditions): array
    {
        return (new MessageRule(['conditions' => $conditions]))->audience(now('Asia/Damascus'))
            ->orderBy('id')->pluck('name')->all();
    }

    private function person(string $name, array $answers): PhoneNumbers
    {
        static $number = 100;

        return PhoneNumbers::forceCreate($answers + ['name' => $name, 'phone' => '+963900000' . $number++, 'hall_id' => 1]);
    }

    public function test_every_answer_can_be_a_condition_and_conditions_combine(): void
    {
        $site = \App\Models\Site::create(['slug' => 'cond-site', 'name_en' => 'Cond', 'name_ar' => 'Cond']);
        $this->person('A', [
            'site_id' => $site->id, 'gender' => 'male', 'job' => 'student', 'feedback' => 'good',
            'date_of_birth' => '2009-03-10', 'occurrence_count' => 3, 'created_at' => '2027-01-31 21:30:00',
        ]);
        $this->person('B', [
            'gender' => 'female', 'job' => 'other', 'job_other' => 'Baker 100%', 'feedback' => 'intermediate',
            'feedback_note' => 'Too loud', 'date_of_birth' => '2009-03-11', 'created_at' => '2027-01-31 20:30:00',
        ]);
        $this->person('C', []);

        $this->assertSame(['A', 'B', 'C'], $this->matching([]));
        $this->assertSame(['A', 'B', 'C'], $this->matching(['jobs' => [], 'name' => '', 'age_from' => null]));
        $this->assertSame(['A'], $this->matching(['sites' => [(string) $site->id]]));
        $this->assertSame(['B'], $this->matching(['genders' => ['female']]));
        $this->assertSame(['A', 'B'], $this->matching(['jobs' => ['student', 'other']]));
        $this->assertSame(['B'], $this->matching(['feedback' => ['intermediate']]));
        $this->assertSame(['B'], $this->matching(['job_other' => '100%']));
        $this->assertSame([], $this->matching(['job_other' => 'B_ker']));
        $this->assertSame(['B'], $this->matching(['feedback_note' => 'loud']));
        $this->assertSame(['A'], $this->matching(['visits_from' => 2]));
        // A turns 18 today, B tomorrow, and C has no date of birth.
        $this->assertSame(['A'], $this->matching(['age_from' => 18]));
        $this->assertSame(['B'], $this->matching(['age_to' => 17]));
        $this->assertSame(['A', 'B'], $this->matching(['age_from' => 0]));
        // 21:30 UTC is already 1 February in Damascus.
        $this->assertSame(['A'], $this->matching(['signed_up_from' => '2027-02-01', 'signed_up_until' => '2027-02-01']));
        $this->assertSame(['B'], $this->matching(['signed_up_until' => '2027-01-31']));
        $this->assertSame([], $this->matching(['jobs' => ['student'], 'genders' => ['female']]));
    }

    public function test_a_date_rule_sends_once_to_each_matching_person(): void
    {
        $rule = $this->rule('on_day', 0, [
            'based_on' => 'date', 'send_on' => '2027-03-10', 'conditions' => ['jobs' => ['student']],
        ]);
        $this->person('Student', ['job' => 'student']);
        $this->person('Doctor', ['job' => 'doctor']);

        $this->at('2027-03-09 10:00');
        $this->assertCount(0, $this->runMessages());
        $this->at('2027-03-10 10:00');
        $this->assertSame(['on_day 0 Student'], $this->runMessages());

        // Moving the date does not write to the same person again.
        $rule->update(['send_on' => '2027-03-12']);
        $this->at('2027-03-12 10:00');
        $this->assertCount(1, $this->runMessages());
    }

    public function test_sign_up_rules_follow_the_sign_up_day(): void
    {
        $this->rule('after', 2, ['based_on' => 'sign_up']);
        $this->person('Late evening', ['created_at' => '2027-03-07 21:30:00']); // 8 March in Damascus
        $this->person('Day before', ['created_at' => '2027-03-07 20:30:00']);

        $this->assertSame(['after 2 Late evening'], $this->runMessages());
    }

    public function test_a_welcome_goes_out_right_after_signing_up_and_only_once(): void
    {
        $this->rule('on_day', 0, ['based_on' => 'sign_up']);
        $this->person('Old', ['created_at' => '2027-03-01 08:00:00']);
        $this->at('2027-03-10 23:58');
        $this->customer(null);
        $this->at('2027-03-11 00:03');
        $this->assertSame(['on_day 0 Test Person'], $this->runMessages());

        // The same person at another site, weeks later.
        $this->at('2027-04-01 15:00');
        $this->customer(null, '+963900000001', 2);
        $this->assertCount(1, $this->runMessages());
    }

    public function test_switching_off_stops_a_run_that_is_going(): void
    {
        $rule = $this->rule('on_day', 0, ['based_on' => 'date', 'send_on' => '2027-03-10']);
        $this->person('One', []);
        $this->person('Two', []);
        Sleep::whenFakingSleep(fn () => $rule->update(['active' => false]));

        $this->assertCount(1, $this->runMessages());
    }

    public function test_admin_sees_the_reach_before_switching_on(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Repeater::fake();
        $this->person('One', ['job' => 'student']);
        $this->person('Two', ['job' => 'student']);
        $this->person('Three', ['job' => 'doctor']);

        Livewire::test(CreateMessageRule::class)
            ->assertSee('3 customers match now.')
            ->fillForm(['name' => 'Students', 'based_on' => 'date', 'send_on' => '2027-03-12', 'send_time' => '10:00',
                'conditions' => ['jobs' => ['student']], 'template_id' => self::TEMPLATE,
                'template_values' => [['value' => '{name}']]])
            ->assertSee('2 customers match now.')
            ->assertSee('$0.20')
            ->call('create')
            ->assertHasNoFormErrors();

        $rule = MessageRule::sole();
        $this->assertFalse((bool) $rule->active);
        $this->assertSame(['jobs' => ['student']], $rule->conditions);
        $this->assertSame('2027-03-12', $rule->send_on);

        Livewire::test(ListMessageRules::class)
            ->mountTableAction('switchOn', $rule)
            ->assertSee('2 customers match now.')
            ->callMountedTableAction();
        $this->assertTrue($rule->refresh()->active);

        // Same people: stays on. Other people: goes off until it is checked again.
        Livewire::test(EditMessageRule::class, ['record' => $rule->id])
            ->fillForm(['name' => 'Renamed'])->call('save')->assertHasNoFormErrors();
        $this->assertTrue($rule->refresh()->active);
        Livewire::test(EditMessageRule::class, ['record' => $rule->id])
            ->fillForm(['conditions' => ['jobs' => []]])->call('save')->assertHasNoFormErrors()
            ->assertNotified('The rule was switched off');
        $this->assertFalse($rule->refresh()->active);
    }

    public function test_a_range_can_be_open_on_one_side(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Repeater::fake();
        $form = fn (array $conditions) => Livewire::test(CreateMessageRule::class)->fillForm([
            'name' => 'Range', 'template_id' => self::TEMPLATE, 'template_values' => [['value' => 'x']],
            'conditions' => $conditions,
        ])->call('create');

        $form(['age_to' => 17])->assertHasNoFormErrors();
        $form(['age_from' => 18])->assertHasNoFormErrors();
        $form(['signed_up_until' => '2027-03-01'])->assertHasNoFormErrors();
        $form(['age_from' => 30, 'age_to' => 9])->assertHasFormErrors(['conditions.age_to']);
        $form(['age_from' => 9, 'age_to' => 30])->assertHasNoFormErrors();
        $form(['signed_up_from' => '2027-03-02', 'signed_up_until' => '2027-03-01'])
            ->assertHasFormErrors(['conditions.signed_up_until']);
    }

    public function test_admin_can_create_and_edit_rules(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(CreateMessageRule::class)
            ->fillForm(['name' => 'Week', 'timing' => 'before', 'days' => 0, 'send_time' => '10:00', 'template_id' => 'birthday'])
            ->call('create')
            ->assertHasFormErrors(['days', 'template_id'])
            ->fillForm(['days' => 7, 'template_id' => self::TEMPLATE])
            ->call('create')
            ->assertHasNoFormErrors();

        $rule = MessageRule::sole();
        $this->assertFalse($rule->active);
        $this->assertSame('birthday', $rule->based_on);
        $this->assertSame(7, $rule->days);
        $this->assertSame(['{name}'], $rule->template_values);

        Livewire::test(EditMessageRule::class, ['record' => $rule->id])
            ->fillForm(['timing' => 'on_day'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('On the birthday', $rule->refresh()->timingLabel());

        $this->get('/admin/message-rules')->assertOk()->assertSee('Week');
        $this->get('/admin/message-logs')->assertOk();
    }

    public function test_the_request_matches_the_wevlix_api(): void
    {
        $this->rule('on_day', 0, ['template_values' => ['{name}', 'cake']]);
        $this->customer('1990-03-10', '+963 0900 000 001')->update(['name' => "Two  \n Lines"]);

        $this->runMessages();

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->hasHeader('X-API-Key', 'test-key')
            && $request['to'] === '+963900000001'
            && $request['templateId'] === self::TEMPLATE
            && $request['variables'] === ['Two Lines', 'cake']);
        $this->assertSame('msg-1', MessageLog::sole()->provider_message_id);
    }

    public function test_nothing_is_sent_without_a_template_key_or_switch(): void
    {
        $rule = $this->rule('on_day', 0, ['template_id' => null]);
        $this->customer('1990-03-10');
        $this->assertCount(0, $this->runMessages());

        $rule->update(['template_id' => self::TEMPLATE]);
        config(['services.wevlix.sending' => false]);
        $this->assertCount(0, $this->runMessages());
        config(['services.wevlix.sending' => true, 'services.wevlix.key' => null]);
        $this->assertCount(0, $this->runMessages());
        $this->assertSame(0, MessageLog::count());
    }

    public function test_bulk_button_sends_once_per_phone_and_respects_the_switch(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Repeater::fake();
        $customers = [$this->customer(null), $this->customer(null, '+9630900000001', 2), $this->customer(null, '+963900000002')];
        $send = fn () => Livewire::test(ListPhoneNumbers::class)->callTableBulkAction('sendBulkMessage', $customers, [
            'template_id' => self::TEMPLATE, 'template_values' => [['value' => 'Hi {name}']],
        ])->assertHasNoTableBulkActionErrors();

        config(['services.wevlix.sending' => false]);
        $send()->assertNotified('WhatsApp sending is off');
        $this->assertCount(0, $this->sent());

        config(['services.wevlix.sending' => true]);
        $send()->assertNotified();
        $this->assertEqualsCanonicalizing([
            ['+963900000001', 'Hi Test Person'],
            ['+963900000002', 'Hi Test Person'],
        ], $this->sent());
    }

    public function test_the_test_command_reports_real_delivery(): void
    {
        Sleep::fake();
        $status = ['status' => 'failed', 'failureCode' => 'X1', 'failureReason' => 'Country', 'executionMode' => 'live'];
        Http::fake(['https://api.wevlix.com/v1/messages/msg-1' => function () use (&$status) {
            return Http::response(['success' => true, 'data' => $status]);
        }]);
        $command = 'whatsapp:test +963900000001 ' . self::TEMPLATE . ' Test';

        $this->artisan($command)->expectsOutput('Not delivered. X1 Country')->assertFailed();
        $status = ['status' => 'delivered', 'executionMode' => 'sandbox'];
        $this->artisan($command)->assertFailed();
        $status = ['status' => 'delivered', 'executionMode' => 'live'];
        $this->artisan($command)->expectsOutput('Delivered.')->assertSuccessful();
        $this->artisan('whatsapp:test 0900000001 ' . self::TEMPLATE)->assertFailed();
    }
}
