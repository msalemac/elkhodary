<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FIX-96: الرئيسية الجديدة — الغلاف .home2 · 5 كروت جنب بعض بحد أقصى · سهم في كل كارت · ستايل وسكريبت الظهور موجودين */
class Fix96HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_uses_new_layout_wrapper_and_tiles(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Content\Database\Seeders\HomeGridSeeder');

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<div class="home2">', $html);
        $cats = substr($html, strpos($html, 'class="cats"'), 3000);
        $this->assertMatchesRegularExpression('/--cols:[1-5];/', $cats);
        $this->assertStringContainsString('class="go" aria-hidden="true"', $cats);

        $css = file_get_contents(public_path('css/store.css'));
        $this->assertStringContainsString('.dark .home2 .cat', $css);
        $this->assertStringContainsString('@media(prefers-reduced-motion:reduce){.home2 .rv', $css);
        $this->assertStringContainsString("document.querySelector('.home2')", file_get_contents(public_path('js/store.js')));
    }
}
