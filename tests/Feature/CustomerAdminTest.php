<?php

namespace Tests\Feature;

use App\Filament\Resources\PhoneNumbersResource\Pages\ListPhoneNumbers;
use App\Filament\Resources\SiteResource\Pages\EditSite;
use App\Filament\Resources\SiteResource\Pages\ListSites;
use App\Models\PhoneNumbers;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerAdminTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_sees_the_new_answers_and_the_form_address(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);

        $site = Site::first();
        $new = PhoneNumbers::create([
            'phone' => '+963900000003', 'site_id' => $site->id, 'name' => 'New Customer',
            'gender' => 'male', 'date_of_birth' => now()->subYears(30)->toDateString(),
            'job' => 'other', 'job_other' => 'Baker',
            'feedback' => 'intermediate', 'feedback_note' => 'Too loud',
        ]);
        // Records from before this form have none of the new answers.
        $old = PhoneNumbers::create(['phone' => '+963900000004', 'hall_id' => 1]);

        Livewire::test(ListPhoneNumbers::class)
            ->assertCanSeeTableRecords([$new, $old])
            ->assertSee(['Baker', 'Too loud', $site->name_ar])
            ->assertTableColumnStateSet('age', 30, $new)
            ->filterTable('site_id', $site->id)
            ->assertCanNotSeeTableRecords([$old]);

        Livewire::test(ListSites::class)->assertSee($site->customer_slug);
        Livewire::test(EditSite::class, ['record' => $site->id])
            ->assertFormSet(['customer_slug' => $site->customer_slug])
            ->call('save')
            ->assertHasNoFormErrors();
    }
}
