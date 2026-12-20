<?php

namespace Modules\Catalog\Support;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemVariant;
use Modules\System\Settings\StoreSettings;

/**
 * PV-1: السعر وكود التاجر للعميل.
 * السعر: الصنف ← الماركة ← القسم (والأقسام اللي فوقه) ← الإعداد العام — أول واحد مش "زي اللي فوقه" يكسب.
 * التكلفة والتاجر وأقل سعر عمرهم ما بيطلعوا من هنا.
 */
class PublicPrice
{
    private static function settings(): ?StoreSettings
    {
        return rescue(fn () => app(StoreSettings::class), null, false);
    }

    public static function visible(Item $item): bool
    {
        if (! in_array($item->status, ['available', 'reserved'], true)) {
            return false;   // المباع والمسودة: من غير سعر
        }
        $chain = $item->category ? array_reverse(array_merge($item->category->ancestors(), [$item->category])) : [];
        foreach (array_merge([$item, $item->brand], $chain) as $level) {
            if ($level && $level->show_price !== null) {
                return (bool) $level->show_price;
            }
        }

        return (bool) self::settings()?->show_prices;
    }

    /** ['text' => '1,250 ج' أو 'من 1,000 لـ 1,400 ج', 'date' => '2026-12-20'|null] أو null */
    public static function for(Item $item, ?ItemVariant $variant = null): ?array
    {
        if (! self::visible($item)) {
            return null;
        }
        $rows = DB::table('item_variants')->where('item_id', $item->id)->whereNull('deleted_at')->where('is_visible', true)
            ->whereNotNull('sale_price')->when($variant, fn ($q) => $q->where('id', $variant->id))->get(['id', 'sale_price']);
        if ($rows->isEmpty()) {
            return null;
        }
        $min = (float) $rows->min('sale_price');
        $max = (float) $rows->max('sale_price');
        $cur = t('store.egp', 'ج');
        $fmt = fn (float $a, float $b) => $a === $b
            ? number_format($a) . ' ' . $cur
            : t('store.price.range', 'من :min لـ :max', ['min' => number_format($a), 'max' => number_format($b)]) . ' ' . $cur;
        $offer = \Modules\Catalog\Models\Offer::bestFor($item, $min);   // O-1: السعر بعد الخصم + القديم متشطّب
        $text = $offer ? $fmt($offer->apply($min), $offer->apply($max)) : $fmt($min, $max);
        $date = self::settings()?->price_date
            ? rescue(fn () => DB::table('sale_prices')->whereIn('variant_id', $rows->pluck('id'))->max('created_at'), null, false)
            : null;

        return ['text' => $text, 'date' => $date ? substr((string) $date, 0, 10) : null,
            'old' => $offer ? $fmt($min, $max) : null, 'offer' => $offer?->label()];
    }

    /** كود التاجر للعميل: لو اختار يظهر (الصنف ← العام) */
    public static function supplierCode(Item $item, ?ItemVariant $variant = null): ?string
    {
        $on = $item->show_supplier_code ?? self::settings()?->show_supplier_code;
        if (! $on) {
            return null;
        }
        $code = $variant?->supplier_code ?? DB::table('item_variants')->where('item_id', $item->id)->whereNull('deleted_at')
            ->where('is_visible', true)->whereNotNull('supplier_code')->orderByDesc('is_default')->orderBy('id')->value('supplier_code');

        return filled($code) ? (string) $code : null;
    }
}
