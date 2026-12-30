<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Services\Models\InstalledJob;
use Tests\TestCase;

/** FIX-132: كل شغلانة ليها صفحة تفاصيل (صور + فيديو + بيانات) · الكارت بيفتحها · من غير موافقة = 404 · في الـ sitemap */
class Fix132JobPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_details_page(): void
    {
        $job = InstalledJob::create(['title' => 'ترصيص كاوتش تجربة', 'car_label' => 'هيونداي توسان', 'summary' => 'وصف الشغلانة',
            'images' => ['jobs/a.jpg', 'jobs/b.jpg'], 'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'consent' => true, 'is_visible' => true, 'done_at' => now()]);
        $hidden = InstalledJob::create(['title' => 'من غير موافقة', 'consent' => false, 'is_visible' => true]);

        $this->get('/our-work')->assertOk()->assertSee($job->url(), false);
        $this->get($job->url())->assertOk()
            ->assertSee('ترصيص كاوتش تجربة')->assertSee('هيونداي توسان')
            ->assertSee('data-gallery=', false)->assertSee('data-thumb="1"', false)
            ->assertSee('data-yt="dQw4w9WgXcQ"', false);
        $this->get($hidden->url())->assertNotFound();
        $this->get('/our-work/999999')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee($job->url(), false)->assertDontSee($hidden->url() . '<', false);
    }
}
