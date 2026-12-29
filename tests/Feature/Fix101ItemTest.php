<?php

namespace Tests\Feature;

use Tests\TestCase;

/** FIX-101: "هيركب على عربيتي؟" مقفول (details) وبيتفتح لوحده لو العربية متسجلة · ستايل جدول المواصفات */
class Fix101ItemTest extends TestCase
{
    public function test_fit_check_is_collapsible(): void
    {
        $view = file_get_contents(resource_path('views/site/fitment/check.blade.php'));
        $this->assertStringContainsString('<details class="fit-acc" data-fit-acc>', $view);
        $this->assertSame(1, substr_count($view, '</details>'));
        $this->assertStringContainsString('data-fit-out', substr($view, strpos($view, '<details'), strpos($view, '</details>') - strpos($view, '<details')));
        $this->assertStringContainsString("querySelector('[data-fit-acc]'); if (acc) acc.open = true", file_get_contents(public_path('js/store.js')));
        $css = file_get_contents(public_path('css/store.css'));
        $this->assertStringContainsString('.fit-acc>summary', $css);
        $this->assertStringContainsString('.item .spec tr:nth-child(odd) td', $css);
    }
}
