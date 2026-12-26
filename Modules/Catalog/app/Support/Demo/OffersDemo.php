<?php

namespace Modules\Catalog\Support\Demo;

use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\Offer;
use Modules\System\Support\Demo;

/** D-4: العروض والخصومات — 4 عروض تجريبية (قسم · ماركة · أصناف · منتهي) عشان صفحة /offers والشارات تبان */
final class OffersDemo
{
    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        $rims = Category::query()->where('key', 'rims')->value('id');
        $brand = Brand::query()->orderBy('id')->value('id');
        $items = Item::query()->whereIn('status', ['available', 'reserved'])->orderByDesc('id')->limit(3)->pluck('id')->all();
        $rows = [
            ['تجريبي — خصم الجنوط 10٪', 'percent', 10, 'categories', ['category_ids' => array_filter([$rims])], 'خصم 10٪', '#dc2626', now()->subDays(2), now()->addDays(12)],
            ['تجريبي — 300 ج على الماركة', 'amount', 300, 'brands', ['brand_ids' => array_filter([$brand])], 'وفّر 300', '#f59e0b', now()->subDay(), now()->addDays(5)],
            ['تجريبي — أطقم مختارة', 'percent', 7, 'items', ['item_ids' => $items], 'عرض الأسبوع', '#16a34a', now(), now()->addDays(7)],
            ['تجريبي — عرض خلص', 'percent', 15, 'all', [], 'خلص', '#6b7280', now()->subDays(20), now()->subDays(3)],
        ];
        foreach ($rows as $i => [$title, $type, $value, $applies, $ids, $badge, $color, $from, $to]) {
            Demo::firstOrCreate(Offer::class, ['title' => $title], [], ['description' => 'عرض تجريبي للتدريب — بيتمسح مع البيانات التجريبية.',
                'type' => $type, 'value' => $value, 'applies_to' => $applies, 'category_ids' => $ids['category_ids'] ?? [], 'brand_ids' => $ids['brand_ids'] ?? [],
                'item_ids' => $ids['item_ids'] ?? [], 'badge_label' => $badge, 'badge_color' => $color, 'starts_at' => $from, 'ends_at' => $to,
                'is_active' => true, 'show_on_page' => true, 'sort_order' => $i + 1]);
        }
        $cmd?->line('   4 عروض (قسم · ماركة · أصناف · منتهي)');
    }
}
