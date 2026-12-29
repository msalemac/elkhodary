<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FIX-102: صفحة الخدمات (.svcpage) — أزرار الأقسام لما يبقى فيه أكتر من قسم · سهم في كل كارت · صفحة الخدمة كمان */
class Fix102ServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_pages_use_new_layout(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Services\Database\Seeders\ServicesSeeder');

        $html = $this->get('/services')->assertOk()->getContent();
        $this->assertStringContainsString('<section class="band svcpage">', $html);
        $cats = \Modules\Services\Models\ServiceCategory::count();
        if ($cats > 1) {
            $this->assertStringContainsString('class="svc-jump"', $html);
        }
        $this->assertStringContainsString('class="svc-go" aria-hidden="true"', $html);

        $s = \Modules\Services\Models\Service::query()->first();
        if ($s) {
            $this->get($s->url())->assertOk()->assertSee('<section class="band svcpage">', false);
        }
        $css = file_get_contents(public_path('css/store.css'));
        $this->assertStringContainsString('.svcpage .svc-opt:has(input:checked)', $css);
        $this->assertStringContainsString('.svcpage .svc-hero:not(:has(img))', $css);
    }
}
