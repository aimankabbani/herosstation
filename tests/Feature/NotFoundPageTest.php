<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unknown_addresses_show_the_site_page_in_the_right_language(): void
    {
        foreach (['/en/nope', '/en/a/b/c', '/en/customer/nope', '/en/page/nope'] as $address) {
            $this->get($address)->assertNotFound()
                ->assertSee('<title>Page not found | Heroes Station</title>', false)
                ->assertSee('<meta name="robots" content="noindex">', false)
                ->assertSee('href="' . url('en/reserve-now') . '"', false);
        }

        foreach (['/nope', '/ar/nope', '/ar/a/b/c', '/storage/thumbs/400/nope.webp'] as $address) {
            $this->get($address)->assertNotFound()->assertSee('الصفحة غير موجودة')->assertSee('dir="rtl"', false);
        }
    }

    public function test_a_logged_in_visitor_stays_logged_in_on_the_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/en/a/b/c')->assertNotFound()->assertSee($user->name)->assertDontSee('href="#" data-bs-toggle="modal" data-bs-target="#loginModal"', false);
    }
}
