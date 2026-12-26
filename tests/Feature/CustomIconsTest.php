<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Modules\System\Models\CustomIcon;
use Modules\System\Support\Icons;
use Modules\System\Support\SvgSanitizer;
use Tests\TestCase;

/** F-85: أيقوناتي — رفع، تنضيف SVG، اختيار، وعرض في الموقع */
class CustomIconsTest extends TestCase
{
    use RefreshDatabase;

    public function test_svg_sanitizer_removes_code(): void
    {
        $dirty = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" onload="alert(1)"><script>alert(2)</script>'
            . '<a href="javascript:alert(3)"><circle cx="12" cy="12" r="10" fill="red" onclick="x()"/></a>'
            . '<foreignObject><div>x</div></foreignObject><use href="https://evil.test/a.svg#x"/><use href="#ok"/></svg>';
        $clean = SvgSanitizer::clean($dirty);
        $this->assertNotNull($clean);
        foreach (['<script', 'onload', 'onclick', 'javascript:', 'foreignObject', 'evil.test'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $clean);
        }
        $this->assertStringContainsString('<circle', $clean);
        $this->assertStringContainsString('#ok', $clean);
        $this->assertNull(SvgSanitizer::clean('<!DOCTYPE svg [<!ENTITY x "y">]><svg/>'));
        $this->assertNull(SvgSanitizer::clean('<html><body>x</body></html>'));
    }

    public function test_upload_pick_and_render(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        Storage::fake('public');
        Storage::disk('public')->put('icons/w.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" onload="x()"><circle cx="12" cy="12" r="9"/></svg>');
        $icon = CustomIcon::create(['name' => 'جنط سبور', 'key' => 'sport-rim', 'path' => 'icons/w.svg']);
        $this->assertStringNotContainsString('onload', Storage::disk('public')->get('icons/w.svg'));   // اتنضّف وهو بيتحفظ

        $this->assertSame('custom:sport-rim', $icon->value());
        $this->assertTrue(Icons::isValid('custom:sport-rim'));
        $this->assertFalse(Icons::isValid('custom:nope'));
        $this->assertContains('custom:sport-rim', Icons::popular());
        $this->assertContains('custom:sport-rim', Icons::search('سبور'));
        $this->assertStringContainsString('أيقوناتي', Icons::optionHtml('custom:sport-rim'));

        $html = Blade::render('<x-site-icon name="custom:sport-rim" class="w-6" />');
        $this->assertStringContainsString('<image href="', $html);
        $this->assertStringContainsString('icons/w.svg', $html);
        $this->assertStringContainsString('w-6', $html);
        $this->assertStringContainsString('<svg', Blade::render('<x-site-icon name="house" />'));   // المكتبة زي ما هي

        // SVG بايظ ← مرفوض وبيتمسح
        Storage::disk('public')->put('icons/bad.svg', '<html>nope</html>');
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        CustomIcon::create(['name' => 'بايظ', 'path' => 'icons/bad.svg']);
    }
}
