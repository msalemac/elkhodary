<?php

namespace Modules\Catalog\Support;

use Illuminate\Support\Facades\DB;

/**
 * F-84: أقصى خصم مسموح وأقل سعر بيع.
 *   النسبة: الصنف ← أقرب قسم فوقه فيه نسبة ← العام (إعدادات المتجر) — الأدق يكسب. فاضي = زي اللي فوقه.
 *   أقل سعر = سعر البيع × (1 − النسبة ÷ 100). نسبة 0 = ممنوع أي خصم تحت سعر البيع.
 * بيستخدمه: وضع الأسعار في المعرض (الموظف يشوف الحد) + شاشة البيعة (الموظف ممنوع تحته، والمدير بتأكيد).
 */
final class PriceFloor
{
    public static function globalPercent(): float
    {
        return (float) rescue(fn () => app(\Modules\System\Settings\StoreSettings::class)->max_discount, 0, false);
    }

    /** نسب الأصناف دي [item_id => ٪] بأقل عدد استعلامات */
    public static function percents(array $itemIds): array
    {
        $items = DB::table('items')->whereIn('id', $itemIds)->get(['id', 'max_discount', 'primary_category_id']);
        $cats = DB::table('categories')->get(['id', 'parent_id', 'max_discount'])->keyBy('id');
        $global = self::globalPercent();
        $out = [];
        foreach ($items as $it) {
            $p = $it->max_discount;
            for ($c = $cats[$it->primary_category_id] ?? null, $i = 0; $p === null && $c && $i < 20; $c = $cats[$c->parent_id] ?? null, $i++) {
                $p = $c->max_discount;
            }
            $out[$it->id] = self::clamp($p ?? $global);
        }

        return $out;
    }

    public static function percentForItem(int $itemId): float
    {
        return self::percents([$itemId])[$itemId] ?? self::clamp(self::globalPercent());
    }

    public static function min(float $price, float $percent): float
    {
        return round($price * (1 - self::clamp($percent) / 100), 2);
    }

    /**
     * سطور البيعة + الخصم على البيعة كلها ← null لو تمام، أو [floor, actual, lines] لو أقل من المسموح.
     * سطر = ['variant_id', 'qty', 'unit_price', 'item_unit_id'?] — الحد بيتحسب على سعر الصنف (أو الوحدة) الأصلي.
     */
    public static function check(array $lines, float $discount = 0): ?array
    {
        $lines = array_values(array_filter($lines, fn ($l) => ! empty($l['variant_id']) && (float) ($l['qty'] ?? 0) > 0));
        if (! $lines) {
            return null;
        }
        $variants = DB::table('item_variants')->whereIn('id', array_column($lines, 'variant_id'))->get(['id', 'item_id', 'sale_price'])->keyBy('id');
        $pct = self::percents($variants->pluck('item_id')->unique()->all());
        $floor = $actual = 0.0;
        $bad = [];
        foreach ($lines as $l) {
            $v = $variants[$l['variant_id']] ?? null;
            if (! $v || $v->sale_price === null) {
                continue;   // مفيش سعر بيع للصنف ← مفيش حد
            }
            $unit = ($l['item_unit_id'] ?? null) ? DB::table('item_units')->where('id', $l['item_unit_id'])->first(['sale_price', 'factor']) : null;
            $base = (float) ($unit?->sale_price ?: (float) $v->sale_price * ($unit ? max(0.001, (float) ($unit->factor ?? 1)) : 1.0));   // نفس حساب شاشة البيعة
            $min = self::min($base, $pct[$v->item_id] ?? 0);
            $qty = (float) $l['qty'];
            $floor += $min * $qty;
            $actual += (float) ($l['unit_price'] ?? 0) * $qty;
            if ((float) ($l['unit_price'] ?? 0) < $min - 0.005) {
                $bad[] = ['variant_id' => $v->id, 'min' => $min, 'price' => (float) $l['unit_price'], 'percent' => $pct[$v->item_id] ?? 0];
            }
        }
        $actual -= max(0, $discount);

        return ($actual < $floor - 0.005 || $bad) ? ['floor' => round($floor, 2), 'actual' => round($actual, 2), 'lines' => $bad] : null;
    }

    private static function clamp(?float $p): float
    {
        return max(0.0, min(100.0, (float) $p));
    }
}
