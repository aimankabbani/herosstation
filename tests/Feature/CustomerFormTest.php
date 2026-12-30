<?php

namespace Tests\Feature;

use App\Models\PhoneNumbers;
use App\Models\Site;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerFormTest extends TestCase
{
    use DatabaseTransactions;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();

        $this->site = Site::create([
            'name_en' => 'Test Hall',
            'name_ar' => 'صالة تجريبية',
            'slug' => 'Test-Hall',
        ]);
    }

    private function answers(array $changes = []): array
    {
        return array_merge([
            'name' => 'Test Customer',
            'dob' => '2000-05-10',
            'gender' => 'female',
            'country_code' => '+963',
            'phone' => '900000001',
            'job' => 'student',
            'feedback' => 'good',
        ], $changes);
    }

    private function send(array $changes = [])
    {
        return $this->post('/ar/customer/test-hall', $this->answers($changes));
    }

    public function test_every_site_has_a_form_and_a_follow_page(): void
    {
        foreach (Site::all() as $site) {
            $this->assertNotEmpty($site->customer_slug);
            $this->get("/ar/customer/{$site->customer_slug}")->assertOk()->assertSee($site->name_ar);
            $this->get("/en/customer/{$site->customer_slug}")->assertOk()->assertSee($site->name_en);
            $this->get("/ar/customer/{$site->customer_slug}/follow")->assertOk()->assertSee('instagram.com');
        }

        $this->get('/ar/customer/no-such-site')->assertNotFound();
    }

    public function test_it_saves_the_customer_for_the_site_in_the_address(): void
    {
        $this->send(['site_id' => 999])->assertRedirect('/ar/customer/test-hall/follow');

        $this->assertDatabaseHas('phone_numbers', [
            'phone' => '+963900000001',
            'site_id' => $this->site->id,
            'date_of_birth' => '2000-05-10',
            'job' => 'student',
            'feedback' => 'good',
            'occurrence_count' => 1,
        ]);
    }

    public function test_every_field_is_required(): void
    {
        $this->post('/ar/customer/test-hall', [])->assertSessionHasErrors([
            'name', 'dob', 'gender', 'country_code', 'phone', 'job', 'feedback',
        ]);
    }

    public function test_text_is_required_only_for_other_job_and_intermediate_feedback(): void
    {
        $this->send(['job' => 'other', 'feedback' => 'intermediate'])
            ->assertSessionHasErrors(['job_other', 'feedback_note']);

        $this->send(['job_other' => 'ignored', 'feedback_note' => 'ignored'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phone_numbers', [
            'phone' => '+963900000001', 'job_other' => null, 'feedback_note' => null,
        ]);

        $this->send([
            'phone' => '900000002',
            'job' => 'other', 'job_other' => 'Baker',
            'feedback' => 'intermediate', 'feedback_note' => 'Too loud',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phone_numbers', [
            'phone' => '+963900000002', 'job_other' => 'Baker', 'feedback_note' => 'Too loud',
        ]);
    }

    public function test_a_return_visit_is_counted_once_a_day(): void
    {
        $this->send();
        $this->send(['feedback' => 'excellent'])->assertRedirect();

        $record = PhoneNumbers::where('site_id', $this->site->id)->sole();
        $this->assertSame('excellent', $record->feedback);
        $this->assertSame(1, $record->occurrence_count);

        $this->travel(1)->days();
        $this->send();
        $this->assertSame(2, $record->fresh()->occurrence_count);
    }
}
