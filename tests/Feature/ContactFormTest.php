<?php

namespace Tests\Feature;

use App\Filament\Resources\ContactResource;
use App\Filament\Resources\ContactResource\Pages\ListContacts;
use App\Models\Contact;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use DatabaseTransactions;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();

        $this->site = Site::create(['name_en' => 'Test Hall', 'name_ar' => 'صالة تجريبية', 'slug' => 'test-hall']);
    }

    private function send(array $changes = [], string $locale = 'ar')
    {
        return $this->followingRedirects()->from("/$locale/test-hall")->post("/$locale/contact/send", array_merge([
            'site_id' => $this->site->id,
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'subject' => 'Birthday party',
            'message' => 'هل يوجد مكان يوم الجمعة؟',
        ], $changes));
    }

    public function test_it_saves_the_message_and_thanks_the_customer_in_their_language(): void
    {
        $this->send()->assertOk()->assertSee('وصلتنا رسالتك');
        $this->send(['subject' => ''], 'en')->assertOk()->assertSee('We received your message');

        $messages = Contact::where('site_id', $this->site->id)->orderBy('id')->get();
        $this->assertCount(2, $messages);
        $this->assertSame('هل يوجد مكان يوم الجمعة؟', $messages[0]->message);
        $this->assertSame('Birthday party', $messages[0]->subject);
        $this->assertNull($messages[0]->read_at);
        $this->assertNull($messages[1]->subject);
    }

    public function test_it_shows_what_is_wrong_and_keeps_what_was_typed(): void
    {
        $this->send(['email' => 'not-an-email', 'message' => ''])
            ->assertSee(['أدخل بريداً إلكترونياً صحيحاً.', 'هذا الحقل مطلوب.', 'Birthday party'])
            ->assertDontSee('وصلتنا رسالتك');

        $this->assertDatabaseMissing('contacts', ['site_id' => $this->site->id]);
    }

    public function test_it_does_not_save_spam_or_messages_for_unknown_sites(): void
    {
        $this->send(['leave_empty' => 'https://spam.example'])->assertOk();
        $this->send(['site_id' => 0])->assertNotFound();

        $this->assertDatabaseMissing('contacts', ['site_id' => $this->site->id]);
    }

    public function test_admin_sees_new_messages_and_opening_one_marks_it_read(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);

        $this->send();
        $message = Contact::where('site_id', $this->site->id)->sole();
        $new = (int) ContactResource::getNavigationBadge();

        Livewire::test(ListContacts::class)
            ->assertCanSeeTableRecords([$message])
            ->assertTableColumnStateSet('status', 'New', $message)
            ->mountTableAction('view', $message)
            ->assertSee(['Birthday party', 'هل يوجد مكان يوم الجمعة؟'])
            ->assertTableColumnStateSet('status', 'Read', $message->refresh());

        $this->assertNotNull($message->refresh()->read_at);
        $this->assertSame($new - 1, (int) ContactResource::getNavigationBadge());
    }
}
