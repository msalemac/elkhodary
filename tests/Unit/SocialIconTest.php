<?php

namespace Tests\Unit;

use Modules\System\Support\Site;
use PHPUnit\Framework\TestCase;

class SocialIconTest extends TestCase
{
    public function test_other_links_get_icon_from_url(): void
    {
        $this->assertSame('whatsapp-logo', Site::socialIcon('other', 'https://wa.me/+201271822444'));
        $this->assertSame('map-pin', Site::socialIcon('other', 'https://maps.app.goo.gl/bSM3Y4yC9sNohrcv8'));
        $this->assertSame('map-pin', Site::socialIcon('other', 'https://www.google.com/maps/place/x'));
        $this->assertSame('google-logo', Site::socialIcon('other', 'https://share.google/njmr9883hnq8nIbEk'));
        $this->assertSame('google-logo', Site::socialIcon('other', 'https://g.page/r/abc/review'));
        $this->assertSame('link', Site::socialIcon('other', 'https://example.com'));
        $this->assertSame('facebook-logo', Site::socialIcon('facebook', 'https://wa.me/1'));   // المنصة المختارة تكسب
        $this->assertSame('link', Site::socialIcon('', ''));
    }
}
