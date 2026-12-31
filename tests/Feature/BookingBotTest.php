<?php

namespace Tests\Feature;

use App\Console\Commands\ShowWevlixInboxFormat;
use App\Filament\Resources\BotConversationResource\Pages\ListBotConversations;
use App\Filament\Resources\ReservationResource\Pages\ListReservations;
use App\Http\Services\BookingBotText;
use App\Http\Services\BotMessenger;
use App\Models\BotConversation;
use App\Models\Reservation;
use App\Models\Site;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class BookingBotTest extends TestCase
{
    use DatabaseTransactions;

    private const PHONE = '+963900000001';
    private const TEMPLATE = '9d095bb0-c342-4a3c-8397-a09d646ccffd';

    private Site $site;
    private int $status = 202;
    private int $sent = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // A fake Wevlix. Nothing leaves the machine.
        Http::preventStrayRequests();
        Http::fake(['https://api.wevlix.com/v1/messages/*' => function () {
            return $this->status === 202
                ? Http::response(['success' => true, 'data' => ['messageId' => 'out-' . ++$this->sent, 'status' => 'sent']], 202)
                : Http::response(['success' => false, 'error' => ['message' => 'Closed']], $this->status);
        }]);
        config([
            'services.wevlix.key' => 'test-key', 'services.wevlix.sending' => true, 'bot.enabled' => true,
            'bot.templates' => ['ar' => self::TEMPLATE, 'en' => self::TEMPLATE], 'messages.timezone' => 'Asia/Damascus',
        ]);
        Cache::flush();
        Reservation::query()->delete();
        BotConversation::query()->delete();
        Carbon::setTestNow(Carbon::parse('2027-03-10 10:00', 'Asia/Damascus'));

        $this->site = Site::orderBy('id')->first();
        $this->site->update(['name_en' => 'Go-Kart', 'name_ar' => 'صالة الكارتينغ', 'settings' => ['prices_en' => 'One race: 10', 'hours_ar' => 'كل يوم 10-22']]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function booking(array $extra = []): Reservation
    {
        return Reservation::create($extra + [
            'site_id' => $this->site->id, 'date' => '2027-03-12', 'time' => '18:00',
            'phone_number' => '+963900000099', 'customer_phone' => self::PHONE, 'locale' => 'en',
        ]);
    }

    /** What the bot answers, or null when it stays silent. */
    private function say(string $text, string $phone = self::PHONE, ?string $id = null): ?string
    {
        $before = Http::recorded()->count();
        app(BotMessenger::class)->receive($phone, $text, $id ?? uniqid('in-'), now());
        $new = Http::recorded()->slice($before);

        return $new->isEmpty() ? null : $new->last()[0]['text'];
    }

    public function test_it_is_off_by_default_and_needs_both_switches(): void
    {
        $this->booking();
        foreach ([['bot.enabled' => false], ['bot.enabled' => true, 'services.wevlix.sending' => false]] as $off) {
            config($off);
            $this->assertNull($this->say('menu'));
        }
        $this->assertFalse((require config_path('bot.php'))['enabled']);
        Http::assertNothingSent();
    }

    public function test_a_reservation_saves_the_customers_number_and_sends_the_template(): void
    {
        $form = [
            'site_id' => $this->site->id, 'date' => '2027-03-12', 'time' => '18:00', 'phone_number' => '+963900000099',
            'country_code' => '+963', 'customer_phone' => '900000001', 'locale' => 'ar',
        ];
        $this->actingAs(User::factory()->create())->postJson('/reserve', $form)->assertOk()->assertJson(['status' => true]);

        $this->assertSame(self::PHONE, Reservation::first()->customer_phone);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.wevlix.com/v1/messages/template'
            && $r['to'] === self::PHONE && $r['variables'] === ['صالة الكارتينغ', '12/03/2027', '18:00']);

        // At most three first messages a day to one number.
        foreach (range(1, 4) as $_) {
            $this->postJson('/reserve', $form)->assertOk();
        }
        Http::assertSentCount(3);
    }

    public function test_guests_and_a_failing_wevlix_do_not_break_a_reservation(): void
    {
        $form = ['site_id' => $this->site->id, 'date' => '2027-03-12', 'time' => '18:00', 'phone_number' => '1',
            'country_code' => '+963', 'customer_phone' => '900000001'];
        $this->postJson('/reserve', $form)->assertOk();
        Http::assertNothingSent();

        $this->status = 500;
        $this->actingAs(User::factory()->create())->postJson('/reserve', $form)->assertOk();
        foreach (['12', '90000000'] as $wrong) {
            $this->postJson('/reserve', ['customer_phone' => $wrong] + $form)->assertStatus(422);
        }
        $this->postJson('/reserve', ['customer_phone' => '0900000001'] + $form)->assertOk();
        $this->assertSame(self::PHONE, Reservation::latest('id')->first()->customer_phone);
        $this->postJson('/reserve', ['country_code' => '+49', 'customer_phone' => '01510000000'] + $form)->assertOk();
        $this->assertSame('+491510000000', Reservation::latest('id')->first()->customer_phone);
        $this->postJson('/reserve', array_diff_key($form, ['country_code' => 1, 'customer_phone' => 1]))->assertOk();
    }

    public function test_status_never_claims_more_than_the_admin_panel_says(): void
    {
        $booking = $this->booking();
        $this->assertStringContainsString('not confirmed it yet', $this->say('my booking'));
        $booking->update(['status' => 'confirmed']);
        $this->assertStringContainsString('is confirmed: Go-Kart, 12/03/2027 at 18:00', $this->say('1'));
        $this->assertStringContainsString('حجزك مؤكد', $this->say('حجزي'));
    }

    public function test_a_change_is_only_a_request(): void
    {
        $booking = $this->booking(['status' => 'confirmed']);
        $this->say('2');
        $this->assertStringContainsString('from today on', $this->say('01/03/2026'));
        $this->assertStringContainsString('15/03/2027', $this->say('١٥/٣'));
        $this->assertStringContainsString('stays as it is until', $this->say('5 pm'));

        $booking->refresh();
        $this->assertSame(['2027-03-12', '2027-03-15', '17:00:00'], [$booking->date, $booking->requested_date, $booking->requested_time]);
        $this->assertStringContainsString('not accepted the change yet', $this->say('1'));
    }

    public function test_cancelling_asks_first(): void
    {
        $booking = $this->booking();
        $this->say('cancel');
        $this->assertStringContainsString('Nothing was cancelled', $this->say('no'));
        $this->assertSame('new', $booking->refresh()->status);
        $this->say('إلغاء');
        $this->assertStringContainsString('تم إلغاء حجزك', $this->say('نعم'));
        $this->assertSame('cancelled', $booking->refresh()->status);
        $this->assertStringContainsString('لم أجد', $this->say('1'));
    }

    public function test_a_customer_only_reaches_their_own_coming_bookings(): void
    {
        $other = $this->booking(['customer_phone' => '+963900000002']);
        $this->booking(['date' => '2027-03-01']);
        $this->assertStringContainsString('cannot find', $this->say('cancel'));
        $this->assertSame('new', $other->refresh()->status);
    }

    public function test_several_bookings_are_numbered(): void
    {
        $this->booking();
        $second = $this->booking(['date' => '2027-03-14']);
        $this->assertStringContainsString("\n2. Go-Kart, 14/03/2027", $this->say('cancel'));
        $this->say('2');
        $this->say('yes');
        $this->assertSame('cancelled', $second->refresh()->status);
        $this->assertSame(1, Reservation::where('status', 'new')->count());
    }

    public function test_prices_and_hours_come_from_the_site_only(): void
    {
        $this->booking();
        $this->assertStringContainsString('One race: 10', $this->say('how much is it?'));
        $this->assertStringContainsString('كل يوم 10-22', $this->say('شو أوقات الدوام؟'));
        $this->site->update(['settings' => []]);
        $this->assertStringContainsString('do not have the prices', $this->say('price'));
        // Without a booking it asks which activity.
        $this->assertStringContainsString('1. Go-Kart', $this->say('prices', '+963900000003'));
        $this->assertStringContainsString('for Go-Kart', $this->say('1', '+963900000003'));
    }

    public function test_a_person_takes_over_and_the_bot_stays_silent(): void
    {
        $this->booking();
        $this->assertStringContainsString('passed this chat to our team', $this->say('0'));
        $this->assertNull($this->say('cancel'));
        $this->assertStringContainsString('How can we help', $this->say('menu'));
        $this->say('blah blah');
        $this->assertStringContainsString('passed this chat', $this->say('blah again'));
    }

    public function test_a_repeated_or_old_message_is_not_answered(): void
    {
        $this->assertNotNull($this->say('menu', id: 'same'));
        $this->assertNull($this->say('menu', id: 'same'));
        app(BotMessenger::class)->receive(self::PHONE, 'menu', 'old', now()->subHours(25));
        Http::assertSentCount(1);
    }

    public function test_a_failed_reply_goes_to_staff(): void
    {
        $this->status = 400;
        $this->say('menu');
        $chat = BotConversation::first();
        $this->assertTrue($chat->needs_staff);
        $this->assertStringContainsString('HTTP 400', $chat->messages->last()->error);
    }

    public function test_staff_decide_in_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $booking = $this->booking();
        $this->say('change');
        $this->say('tomorrow');
        $this->say('19:30');

        Livewire::test(ListReservations::class)->assertOk()->callTableAction('acceptChange', $booking->refresh());
        $booking->refresh();
        $this->assertSame(['2027-03-11', '19:30:00', 'confirmed', null], [$booking->date, $booking->time, $booking->status, $booking->requested_date]);
        $this->assertStringContainsString('changed and is confirmed: Go-Kart, 11/03/2027 at 19:30', Http::recorded()->last()[0]['text']);

        // After 24 hours WhatsApp allows no free text, so nothing is sent.
        $count = Http::recorded()->count();
        Carbon::setTestNow(now()->addHours(25));
        Livewire::test(ListReservations::class)->callTableAction('cancel', $booking);
        $this->assertSame('cancelled', $booking->refresh()->status);
        $this->assertSame($count, Http::recorded()->count());
    }

    public function test_staff_reply_from_the_chat_list(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->say('team');
        $chat = BotConversation::first();
        Livewire::test(ListBotConversations::class)->assertOk()
            ->mountTableAction('open', $chat)->assertSee('passed this chat')
            ->setTableActionData(['text' => 'Hello from the team'])->callMountedTableAction();
        $this->assertSame('Hello from the team', Http::recorded()->last()[0]['text']);
        Livewire::test(ListBotConversations::class)->callTableAction('handBack', $chat);
        $this->assertFalse($chat->refresh()->needs_staff);
    }

    public function test_it_reads_dates_and_times(): void
    {
        $now = CarbonImmutable::parse('2027-03-10 10:00', 'Asia/Damascus');
        foreach (['25/3' => '2027-03-25', '1.2' => '2028-02-01', '2027-04-02' => '2027-04-02', 'بكرة' => '2027-03-11',
            '31/02' => null, '9/3/2027' => null, 'hello' => null] as $text => $date) {
            $this->assertSame($date, BookingBotText::date(BookingBotText::clean($text), $now), $text);
        }
        foreach (['17:30' => '17:30', '5 pm' => '17:00', '٥ مساءً' => '17:00', 'الساعة 9 صباحا' => '09:00', '09:30' => '09:30',
            '12 am' => '00:00', '12 pm' => '12:00', '5' => null, '5:30' => null, '25:00' => null, 'later' => null] as $text => $time) {
            $this->assertSame($time, BookingBotText::time(BookingBotText::clean((string) $text)), (string) $text);
        }
    }

    public function test_the_inbox_format_hides_what_customers_wrote(): void
    {
        $this->assertSame(
            ['data' => [['phone' => 'string', 'at' => 'date and time', 'n' => 'int']]],
            ShowWevlixInboxFormat::shape(['data' => [['phone' => self::PHONE, 'at' => '2027-01-01T10:00:00Z', 'n' => 5], ['phone' => 'x']]]),
        );
    }
}
