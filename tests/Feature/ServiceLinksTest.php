<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Services\Models\Service;
use Modules\Services\Models\ServiceCategory;
use Tests\TestCase;

/** F-82: صفحة قسم الخدمات + روابط إنجليزي ثابتة + التحويل من القديم */
class ServiceLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_page_english_links_and_redirects(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        // زي الإنتاج قبل F-82: روابط عربي
        $cat = ServiceCategory::query()->create(['name' => 'الكاوتش', 'slug' => 'tmp', 'is_visible' => true]);
        \DB::table('service_categories')->where('id', $cat->id)->update(['slug' => 'الكاوتش']);
        $svc = Service::query()->create(['name' => 'لحام كاوتش', 'slug' => 'tmp2', 'service_category_id' => $cat->id, 'is_visible' => true]);
        \DB::table('services')->where('id', $svc->id)->update(['slug' => 'لحام-كاوتش']);

        $this->artisan('services:english-links', ['--yes' => true])->assertSuccessful();
        $this->assertSame('tires', $cat->fresh()->slug);
        $this->assertSame('tire-repair', $svc->fresh()->slug);

        $this->get('/services/c/tires')->assertOk()->assertSee('لحام كاوتش');
        $this->get('/services/tire-repair')->assertOk();
        $this->get('/services/' . rawurlencode('لحام-كاوتش'))->assertRedirect(url('/services/tire-repair'))->assertStatus(301);
        $this->get('/services/c/' . rawurlencode('الكاوتش'))->assertRedirect(url('/services/c/tires'));

        // المدير غيّر الرابط ← القديم بيتحوّل للجديد، والتحويل الأقدم كمان
        $svc->refresh()->update(['slug' => 'tire-patch']);
        $this->get('/services/tire-repair')->assertRedirect(url('/services/tire-patch'));
        $this->get('/services/' . rawurlencode('لحام-كاوتش'))->assertRedirect(url('/services/tire-patch'));
        // حفظ عادي من غير ما الرابط يتغيّر ← ما بيتلمسش
        $svc->refresh()->update(['summary' => 'x']);
        $this->assertSame('tire-patch', $svc->fresh()->slug);
        // خدمة جديدة باسم عربي ← رابط لاتيني
        $new = Service::query()->create(['name' => 'ترصيص', 'service_category_id' => $cat->id, 'is_visible' => true]);
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $new->slug);

        $this->assertStringContainsString('/services/c/tires', $this->get('/sitemap.xml')->getContent());
    }
}
