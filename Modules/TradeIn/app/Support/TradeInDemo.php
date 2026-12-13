<?php

namespace Modules\TradeIn\Support;

use Modules\System\Support\Demo;
use Modules\TradeIn\Models\TradeIn;

/** 🧪 5 طلبات "بيع طقمك القديم" تجريبية بحالات مختلفة (من غير صور) */
final class TradeInDemo
{
    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        $rows = [
            ['set', '205/55R16 · جنط 16 5x114.3', 'new', null], ['rims', 'جنط 17 5x112', 'reviewing', null],
            ['tires', '225/45R17', 'offered', 4200], ['set', '195/65R15 · جنط 15 4x100', 'accepted', 6500], ['rims', 'جنط 18 5x120', 'rejected', null],
        ];
        foreach ($rows as $k => [$kind, $size, $status, $offer]) {
            Demo::firstOrCreate(TradeIn::class, ['phone' => '0100000000' . $k], [], [
                'name' => 'تجريبي — عميل ' . ($k + 1), 'governorate' => 'الإسماعيلية', 'kind' => $kind, 'size' => $size, 'qty' => 4,
                'notes' => 'طلب تجريبي.', 'status' => $status, 'offer_price' => $offer, 'offered_at' => $offer ? now()->subDays($k) : null, 'photos' => [],
            ]);
        }
        $cmd?->line('   5 طلبات (تجريبي)');
    }
}
