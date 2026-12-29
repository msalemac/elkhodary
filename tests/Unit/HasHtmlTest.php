<?php

namespace Tests\Unit;

use Modules\Catalog\Support\Storefront;
use PHPUnit\Framework\TestCase;

/** FIX-95: صندوق "التفاصيل" ونص القسم ما يظهروش لما المحرر يسيب <p></p> */
class HasHtmlTest extends TestCase
{
    public function test_empty_editor_html_counts_as_empty(): void
    {
        foreach ([null, '', '<p></p>', '<p><br></p>', '<p>&nbsp;</p>', " <p> \n </p> "] as $html) {
            $this->assertFalse(Storefront::hasHtml($html), var_export($html, true));
        }
        foreach (['<p>جنط أصلي</p>', '<p><img src="a.webp"></p>', 'x'] as $html) {
            $this->assertTrue(Storefront::hasHtml($html), $html);
        }
    }
}
