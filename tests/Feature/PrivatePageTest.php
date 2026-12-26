<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Content\Models\Page;
use Tests\TestCase;

/** F-83: صفحة خاصة بباسورد */
class PrivatePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_page_flow(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        $page = Page::create(['title' => 'أسعار التجار', 'slug' => 'dealers', 'content' => '<p>سر-المحتوى</p>', 'is_published' => true,
            'is_protected' => true, 'password_hash' => Hash::make('first-pass')]);
        $this->assertNotNull($page->password_changed_at);

        $r = $this->get('/dealers')->assertOk();
        $r->assertDontSee('سر-المحتوى')->assertSee('صفحة خاصة');
        $r->assertDontSee('HTTP/1.');   // الهيدرز ما تتطبعش في الصفحة
        $this->assertSame('noindex, nofollow', $r->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('/dealers', $this->get('/sitemap.xml')->getContent());

        $this->post(route('page.unlock', $page), ['password' => 'wrong'])->assertRedirect('/dealers')->assertSessionHasErrors('password');
        $this->get('/dealers')->assertDontSee('سر-المحتوى');

        $this->post(route('page.unlock', $page), ['password' => 'first-pass'])->assertRedirect('/dealers');
        $this->get('/dealers')->assertOk()->assertSee('سر-المحتوى');

        // باسورد جديد ← اللي كان فاتح يتقفل عليه
        $page->update(['password_hash' => Hash::make('second-pass')]);
        $this->get('/dealers')->assertDontSee('سر-المحتوى');
        $this->post(route('page.unlock', $page), ['password' => 'first-pass'])->assertSessionHasErrors('password');

        // القفل مقفول ← الصفحة عادية وترجع لخريطة الموقع
        $page->update(['is_protected' => false]);
        $this->get('/dealers')->assertOk()->assertSee('سر-المحتوى');
        $this->assertStringContainsString('/dealers', $this->get('/sitemap.xml')->getContent());
        $this->post(route('page.unlock', $page), ['password' => 'x'])->assertNotFound();

        // الباسورد عمره ما بيتسجّل في سجل العمليات
        $this->assertFalse(\DB::table('activity_log')->where('properties', 'like', '%$2y$%')->exists());
    }

    public function test_unlock_is_throttled(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $page = Page::create(['title' => 'خاصة', 'slug' => 'private-x', 'content' => '<p>x</p>', 'is_published' => true,
            'is_protected' => true, 'password_hash' => Hash::make('right-pass')]);
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('page.unlock', $page), ['password' => 'no']);
        }
        $this->post(route('page.unlock', $page), ['password' => 'right-pass'])->assertStatus(429);
    }
}
