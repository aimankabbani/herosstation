<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Site;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use DatabaseTransactions;

    private function site(array $changes = []): Site
    {
        return Site::create(array_merge([
            'name_en' => 'Test Hall', 'name_ar' => 'صالة تجريبية', 'slug' => 'Test-Hall',
            'slogan_en' => 'Fun "for" all', 'slogan_ar' => 'متعة للجميع',
        ], $changes));
    }

    public function test_pages_have_their_own_title_description_and_language_links(): void
    {
        $this->site();

        $this->get('/en/test-hall')->assertOk()
            ->assertSee('<title>Test Hall | Heroes Station Damascus</title>', false)
            ->assertSee('content="Fun &quot;for&quot; all.', false)
            ->assertSee('<link rel="canonical" href="' . url('en/Test-Hall') . '">', false)
            ->assertSee('hreflang="ar" href="' . url('ar/Test-Hall') . '"', false);

        $this->get('/ar')->assertOk()->assertSee('<html data-bs-theme="dark" lang="ar">', false)->assertSee('صالة تجريبية');
        $this->get('/')->assertSee('<meta name="google-site-verification"', false);
        $this->get('/')->assertOk()->assertSee('<link rel="canonical" href="' . url('ar') . '">', false);
        $this->get('/ar/reserve-now')->assertOk()->assertSee('rel="canonical"', false);
    }

    public function test_the_admin_text_wins_over_the_automatic_one(): void
    {
        $this->site(['settings' => ['seo_title_en' => 'My title', 'seo_description_en' => 'My description']]);

        $this->get('/en/Test-Hall')->assertSee('<title>My title</title>', false)->assertSee('content="My description"', false);
        $this->get('/ar/Test-Hall')->assertSee('<title>صالة تجريبية | Heroes Station دمشق</title>', false);
    }

    public function test_customer_forms_stay_out_of_google(): void
    {
        $this->site();

        $this->get('/ar/customer/test-hall')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/customer/');
    }

    public function test_the_sitemap_lists_sites_and_published_pages(): void
    {
        $this->site();
        $page = ['title_en' => 'A', 'title_ar' => 'A', 'content_en' => '<p>Text</p>', 'content_ar' => '<p>Text</p>', 'type' => 'home', 'order' => 1];
        Page::create($page + ['slug' => 'page/shown-test', 'is_published' => true]);
        Page::create($page + ['slug' => 'page/hidden-test', 'is_published' => false]);

        $response = $this->get('/sitemap.xml')->assertOk()
            ->assertSee(url('ar/Test-Hall'))->assertSee(url('en/page/shown-test'))->assertDontSee('hidden-test');

        $this->assertNotFalse(simplexml_load_string($response->getContent()));
        $this->get('/en/page/shown-test')->assertOk()->assertSee(url('ar/page/shown-test'));
        $this->get('/en/page/hidden-test')->assertNotFound();
    }

    public function test_uploaded_pictures_are_made_smaller(): void
    {
        Storage::fake('public');
        $picture = imagecreatetruecolor(2000, 1000);
        ob_start();
        imagejpeg($picture);
        Storage::disk('public')->put('hero/صورة 1.jpg', ob_get_clean());
        Storage::disk('public')->put('media/clip.mp4', 'video');

        $url = '/storage/thumbs/400/hero/' . rawurlencode('صورة 1.jpg') . '.webp';
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertSame(400, getimagesize(Storage::disk('public')->path('thumbs/400/hero/صورة 1.jpg.webp'))[0]);

        $this->get('/storage/thumbs/401/hero/' . rawurlencode('صورة 1.jpg') . '.webp')->assertNotFound();
        $this->get('/storage/thumbs/400/hero/missing.jpg.webp')->assertNotFound();
        $this->get('/storage/thumbs/400/media/clip.mp4.webp')->assertRedirect();
    }

    public function test_the_canonical_address_is_https_without_www(): void
    {
        $this->get('http://www.heroesstation.org/ar')
            ->assertSee('<link rel="canonical" href="https://heroesstation.org/ar">', false);
    }

    public function test_the_command_prepares_the_pictures_of_a_site(): void
    {
        Storage::fake('public');
        $picture = imagecreatetruecolor(1000, 500);
        ob_start();
        imagejpeg($picture);
        Storage::disk('public')->put('hero/command.jpg', ob_get_clean());
        $this->site(['hero_image_url' => 'hero/command.jpg']);

        $this->artisan('images:prepare')->assertSuccessful();

        Storage::disk('public')->assertExists('thumbs/800/hero/command.jpg.webp');
        Storage::disk('public')->assertExists('thumbs/1200/hero/command.jpg.jpg');
    }

    public function test_the_migration_fills_only_empty_texts_and_they_fit(): void
    {
        $site = $this->site(['slug' => 'Test-Go-Kart', 'settings' => ['phone_number' => '123', 'seo_title_en' => 'Mine']]);
        Site::where('slug', 'go-kart')->delete();
        $site->update(['slug' => 'Go-Kart']);

        $migration = require database_path('migrations/2026_12_31_050000_fill_seo_texts_for_sites.php');
        $migration->up();

        $settings = $site->fresh()->settings;
        $this->assertSame('123', $settings['phone_number']);
        $this->assertSame('Mine', $settings['seo_title_en']);
        $this->assertStringContainsString('كارتينغ', $settings['seo_title_ar']);

        $texts = (new \ReflectionProperty($migration, 'texts'))->getValue($migration);
        $this->assertCount(15, $texts);
        foreach ($texts as $slug => [$titleAr, $titleEn, $descriptionAr, $descriptionEn]) {
            $this->assertLessThanOrEqual(60, max(mb_strlen($titleAr), mb_strlen($titleEn)), $slug);
            $this->assertLessThanOrEqual(155, max(mb_strlen($descriptionAr), mb_strlen($descriptionEn)), $slug);
        }

        $migration->down();
        $this->assertSame(['phone_number' => '123', 'seo_title_en' => 'Mine'], $site->fresh()->settings);
    }

    public function test_pages_are_sent_compressed(): void
    {
        $response = $this->get('/ar', ['Accept-Encoding' => 'gzip'])->assertOk()->assertHeader('Content-Encoding', 'gzip');

        $this->assertStringContainsString('</html>', gzdecode($response->getContent()));
        $this->get('/ar', ['Accept-Encoding' => ''])->assertHeaderMissing('Content-Encoding');
    }

    public function test_the_admin_panel_keeps_its_script(): void
    {
        $page = $this->get('/admin/login', ['Accept-Encoding' => 'gzip'])->assertOk()->assertHeaderMissing('Content-Encoding');

        $this->assertStringContainsString('/livewire/livewire', $page->getContent());
    }

    public function test_the_compressed_bootstrap_files_match_the_originals(): void
    {
        foreach (['bootstrap.min.css', 'bootstrap.bundle.min.js'] as $file) {
            $path = public_path("assets/vendor/{$file}");
            $this->assertSame(file_get_contents($path), gzdecode(file_get_contents("{$path}.gz")));
        }
    }
}
