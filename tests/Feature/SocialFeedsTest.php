<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\System\Settings\VideoSettings;
use Modules\System\Support\SocialFeeds;
use Tests\TestCase;

/** V-3: إنستجرام وتيك توك أوتوماتيك — الفيديوهات بس، تجديد التوكن، الأخطاء بتتسجّل، والمفاتيح متشفّرة */
class SocialFeedsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $db = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));
        if ((getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '')) === 'mysql' && ! str_ends_with($db, '_test')) {
            $this->fail("قاعدة الاختبار لازم اسمها يخلص بـ _test — الحالية: {$db}");
        }
        parent::setUp();
    }

    public function test_instagram_videos_only_and_token_refresh(): void
    {
        Http::fake([
            'graph.instagram.com/refresh_access_token*' => Http::response(['access_token' => 'NEW-TOKEN', 'expires_in' => 5184000]),
            'graph.instagram.com/me/media*' => Http::response(['data' => [
                ['id' => '1', 'media_type' => 'IMAGE', 'permalink' => 'https://www.instagram.com/p/A/', 'caption' => 'صورة'],
                ['id' => '2', 'media_type' => 'VIDEO', 'permalink' => 'https://www.instagram.com/reel/B/', 'caption' => 'ضبط زوايا #هانتر', 'thumbnail_url' => 'https://cdn/x.jpg', 'timestamp' => '2026-12-20T10:00:00+0000'],
            ]]),
        ]);
        $s = app(VideoSettings::class);
        $s->section_enabled = true;
        $s->instagram_auto = true;
        $s->instagram_token = 'OLD-TOKEN';
        $s->save();

        $this->assertTrue(SocialFeeds::instagram()['ok']);
        $s = app(VideoSettings::class)->refresh();
        $this->assertSame('NEW-TOKEN', $s->instagram_token);
        $this->assertCount(1, $s->instagram_latest);
        $this->assertSame('ضبط زوايا', $s->instagram_latest[0]['title']);
        $this->assertStringNotContainsString('NEW-TOKEN', (string) \DB::table('settings')->where('name', 'instagram_token')->value('payload'));   // متشفّر

        $items = $s->visibleItems();
        $this->assertSame('instagram', $items[0]['source']);
        $this->assertSame('https://cdn/x.jpg', $items[0]['thumb']);
    }

    public function test_tiktok_refresh_and_error_is_recorded(): void
    {
        Http::fake([
            'open.tiktokapis.com/v2/oauth/token/*' => Http::sequence()
                ->push(['access_token' => 'AT', 'expires_in' => 86400, 'refresh_token' => 'RT2'])
                ->push(['error' => 'invalid_grant', 'error_description' => 'refresh token expired'], 400),
            'open.tiktokapis.com/v2/video/list/*' => Http::response(['data' => ['videos' => [
                ['id' => '9', 'title' => 'جنط رجع جديد', 'share_url' => 'https://www.tiktok.com/@x/video/9', 'cover_image_url' => 'https://cdn/t.jpg', 'create_time' => 1766224800],
            ]], 'error' => ['code' => 'ok']]),
        ]);
        $s = app(VideoSettings::class);
        $s->tiktok_auto = true;
        $s->tiktok_client_key = 'ck';
        $s->tiktok_client_secret = 'cs';
        $s->tiktok_refresh_token = 'RT1';
        $s->save();

        $this->assertTrue(SocialFeeds::tiktok()['ok']);
        $s = app(VideoSettings::class)->refresh();
        $this->assertSame('RT2', $s->tiktok_refresh_token);
        $this->assertSame('https://www.tiktok.com/@x/video/9', $s->tiktok_latest[0]['url']);

        $s->tiktok_access_expires_at = now()->subMinute()->toDateTimeString();         // خلص ← تجديد ← فشل
        $s->save();
        $this->assertFalse(SocialFeeds::tiktok()['ok']);
        $this->assertStringContainsString('refresh token expired', app(VideoSettings::class)->refresh()->tiktok_error);
        $this->assertCount(1, app(VideoSettings::class)->refresh()->tiktok_latest);    // القديم ما اتمسحش
    }

    /** V-3: ربط تيك توك — الـ state لازم يطابق، والـ refresh token بيتحفظ */
    public function test_tiktok_connect_callback(): void
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = \App\Models\User::factory()->create(['username' => 'qa_tt', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $s = app(VideoSettings::class);
        $s->tiktok_auto = true;
        $s->tiktok_client_key = 'ck';
        $s->tiktok_client_secret = 'cs';
        $s->save();
        Http::fake(['open.tiktokapis.com/v2/oauth/token/*' => Http::response(['access_token' => 'AT', 'refresh_token' => 'RT', 'expires_in' => 86400])]);

        $r = $this->actingAs($u)->get('/_system/tiktok/connect');
        $this->assertStringStartsWith('https://www.tiktok.com/v2/auth/authorize/', $r->headers->get('Location'));
        parse_str(parse_url($r->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->get('/_system/tiktok/callback?code=C&state=wrong')->assertStatus(419);
        $this->actingAs($u)->get('/_system/tiktok/connect');
        $state = session('tiktok_state');
        $this->get('/_system/tiktok/callback?code=C&state=' . $state)->assertRedirect();
        $this->assertSame('RT', app(VideoSettings::class)->refresh()->tiktok_refresh_token);
        $this->assertSame('ck', $q['client_key']);
    }
}
