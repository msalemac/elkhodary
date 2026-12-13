<?php

namespace Modules\Stock\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Stock\Settings\FinanceSettings;

/** 🏷 أسعار البيع (P-4 — 01 §18.3): سجل بتاريخه ومين وليه · الظاهر = آخر سعر · تنبيه لو التكلفة قرّبت */
final class SalePrices
{
    public static function set(int $variantId, float $price, ?string $reason = null): void
    {
        DB::transaction(function () use ($variantId, $price, $reason) {
            DB::table('sale_prices')->insert(['variant_id' => $variantId, 'price' => round($price, 2), 'reason' => $reason ? mb_substr($reason, 0, 200) : null,
                'user_id' => auth()->id(), 'created_at' => now()]);
            DB::table('item_variants')->where('id', $variantId)->update(['sale_price' => round($price, 2), 'updated_at' => now()]);
        });
        Cache::forget("stock:alert:{$variantId}");
        self::checkAlert($variantId);
    }

    /** التكلفة (المتوسط، وإلا آخر سعر) ÷ سعر البيع — null لو مفيش سعر أو تكلفة */
    public static function costRatio(int $variantId): ?float
    {
        $price = (float) DB::table('item_variants')->where('id', $variantId)->value('sale_price');
        $s = DB::table('variant_cost_stats')->where('variant_id', $variantId)->first();
        $cost = (float) ($s->avg_cost ?? $s->last_cost ?? 0);

        return $price > 0 && $cost > 0 ? $cost / $price : null;
    }

    public static function isAlert(int $variantId): bool
    {
        $pct = (int) (rescue(fn () => app(FinanceSettings::class)->cost_alert_pct, 90, false) ?: 90);
        $r = self::costRatio($variantId);

        return $r !== null && $r * 100 >= $pct;
    }

    /** إشعار للي عنده صلاحية بطاقة الصنف — مرة في اليوم لكل نسخة */
    public static function checkAlert(int $variantId): void
    {
        if (! self::isAlert($variantId) || Cache::has("stock:alert:{$variantId}")) {
            return;
        }
        Cache::put("stock:alert:{$variantId}", 1, now()->addDay());
        $sku = DB::table('item_variants')->where('id', $variantId)->value('sku');
        rescue(fn () => \Modules\Catalog\Support\StaffAlerts::send('View:VariantCard', '⚠ التكلفة قرّبت من سعر البيع: ' . $sku,
            'التكلفة ' . round(self::costRatio($variantId) * 100) . '% من سعر البيع — راجع السعر.',
            \Modules\Stock\Filament\Pages\VariantCard::getUrl(['variant' => $variantId]), 'danger'), report: false);
    }
}
