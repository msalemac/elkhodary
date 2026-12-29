<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FIX-100: صفحة القسم جوه .catpage + ستايلها موجود (2 عمود موبايل · 3 تابلت · شريط الأدوات مضغوط) */
class Fix100CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_page_uses_new_wrapper(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');

        $this->get('/tires')->assertOk()->assertSee('<section class="band catpage">', false);
        $css = file_get_contents(public_path('css/store.css'));
        $this->assertStringContainsString('main:has(.catpage) .ftools-wrap .ftools', $css);
        $this->assertStringContainsString('.catpage .grid{grid-template-columns:1fr 1fr', $css);
        $this->assertStringContainsString('@media(min-width:641px) and (max-width:860px){.catpage .grid{grid-template-columns:repeat(3', $css);
    }
}
