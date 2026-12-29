<?php

namespace Tests\Feature;

use Tests\TestCase;

/** FIX-99: ستايل الهيدر والفوتر وشريط الموبايل + سكريبت الهيدر وقت النزول — وكله بيقف مع "تقليل الحركة" */
class Fix99ChromeTest extends TestCase
{
    public function test_header_footer_mobile_bar_assets(): void
    {
        $css = file_get_contents(public_path('css/store.css'));
        foreach (['.s-header.is-scrolled', '.s-footer::before', '.mnav .on::before', '@keyframes mnav-pop'] as $needle) {
            $this->assertStringContainsString($needle, $css);
        }
        $this->assertStringContainsString('@media(prefers-reduced-motion:reduce){.s-header,.tabs a', $css);
        $this->assertStringContainsString('.mnav .on svg{animation:none}', $css);
        $js = file_get_contents(public_path('js/store.js'));
        $this->assertStringContainsString("classList.toggle('is-scrolled'", $js);
        $this->assertStringContainsString('{ passive: true }', $js);
    }
}
