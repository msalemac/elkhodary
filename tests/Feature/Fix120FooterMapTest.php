<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Settings\AppearanceSettings;
use Modules\System\Settings\ContactSettings;
use Modules\System\Settings\SocialSettings;
use Modules\System\Support\Site;
use Tests\TestCase;

/** FIX-120: خريطة صغيرة في الفوتر · رابط الخريطة من السوشيال لو التواصل فاضي */
class Fix120FooterMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_frame_prefers_embed_then_address(): void
    {
        $this->assertSame('https://www.google.com/maps/embed?pb=x', Site::mapFrame('https://www.google.com/maps/embed?pb=x', 'X', 'Y'));
        $this->assertStringStartsWith('https://maps.google.com/maps?q=', Site::mapFrame('https://evil.example/x', 'الخضري', 'الإسماعيلية'));
        $this->assertNull(Site::mapFrame(null, 'الخضري', null));
    }

    public function test_footer_shows_mini_map_and_address_links_to_map(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $c = app(ContactSettings::class);
        $c->address = 'الإسماعيلية — شارع الغابة';
        $c->map_url = null;
        $c->map_embed_url = null;
        $c->save();
        $so = app(SocialSettings::class);
        $so->links = [['platform' => 'other', 'url' => 'https://maps.app.goo.gl/abc', 'label' => 'الخريطة', 'visible' => true]];
        $so->save();
        $a = app(AppearanceSettings::class);
        $a->footer_show_map = true;
        $a->save();
        Site::flush();

        $html = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('class="f-mapbox"', $html);
        $this->assertStringContainsString('https://maps.google.com/maps?q=', $html);
        $this->assertStringContainsString('href="https://maps.app.goo.gl/abc"', $html);
    }
}
