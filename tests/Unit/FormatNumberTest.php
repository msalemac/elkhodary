<?php

namespace Tests\Unit;

use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Support\ItemAttributes;
use PHPUnit\Framework\TestCase;

/** FIX-94: النسبة 60 كانت بتظهر 6 % · ET30 ← 3 · قطر 20 ← 2 */
class FormatNumberTest extends TestCase
{
    public function test_whole_numbers_keep_their_zeros(): void
    {
        $int = new Attribute(['decimals' => 0]);
        foreach (['60' => '60', '70' => '70', '100' => '100', '20' => '20', '0' => '0', '195' => '195'] as $in => $out) {
            $this->assertSame($out, ItemAttributes::formatNumber($in, $int), $in);
        }
        $dec = new Attribute(['decimals' => 2]);
        foreach (['114.30' => '114.3', '60' => '60', '7.50' => '7.5', '30.00' => '30', '0.00' => '0'] as $in => $out) {
            $this->assertSame($out, ItemAttributes::formatNumber($in, $dec), $in);
        }
        $this->assertSame('60', ItemAttributes::formatNumber(60, null));
    }
}
