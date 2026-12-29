<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Settings\StoreSettings;
use Tests\TestCase;

/** FIX-119: قايمة الهيدر ظاهرة على الموبايل افتراضيًا · تتقفل من اللوحة */
class Fix119HeaderTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_tabs_on_mobile_follow_panel_toggle(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->assertStringNotContainsString('no-mtabs', $this->get('/contact')->assertOk()->getContent());

        $s = app(StoreSettings::class);
        $s->header_tabs_mobile = false;
        $s->save();
        $this->assertStringContainsString('no-mtabs', $this->get('/contact')->getContent());
        $this->assertStringContainsString('body.has-mnav.no-mtabs:not(.has-cta) .bar .tabs{display:none}', file_get_contents(public_path('css/store.css')));
    }
}
