<?php

namespace Modules\Catalog\Support;

use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\ItemVariant;

/**
 * 🔎 بحث الهيدر (STEP 18) — بيفهم اللي العميل كتبه ويوديه للمكان الصح:
 *   1) كودنا (ST-0142) أو كود نسخة (AC-0007-2) ← صفحة الصنف
 *   2) كود التاجر لنسخة ظاهرة ← صفحة الصنف (🔒 الكود نفسه عمره ما بيظهر في أي صفحة)
 *   3) مقاس كاوتش (205/55R16 · 205 55 16) ← حاسبة المقاسات (STEP 22) أو قسم الكاوتش بالفلاتر
 *   4) PCD (5x114.3) أو جنط R17 ← قسم الجنوط بالفلاتر
 *   5) غير كده ← نتايج بالاسم والماركة
 * الأرقام العربي بتتحوّل لإنجليزي.
 */
final class SearchRouter
{
    /** ['redirect' => url] أو ['query' => Builder, 'q' => …] */
    public static function route(string $raw): array
    {
        $q = trim(preg_replace('/\s+/u', ' ', Phone::digits($raw)));
        if ($q === '') {
            return ['empty' => true, 'q' => ''];
        }
        $upper = mb_strtoupper(str_replace(' ', '', $q));

        // 1) كودنا
        if ($item = Storefront::query()->where('code', $upper)->first()) {
            return ['redirect' => Storefront::itemUrl($item), 'kind' => 'code'];
        }
        $variant = ItemVariant::query()->where('sku', $upper)->where('is_visible', true)->whereHas('item', fn (Builder $i) => self::public($i))->first();
        if ($variant) {
            return ['redirect' => Storefront::itemUrl($variant->item, $variant->id), 'kind' => 'code'];
        }

        // 2) كود التاجر (مطابقة كاملة بس — مفيش "شبه" عشان محدش يخمّن أكواد)
        $bySupplier = ItemVariant::query()->where('supplier_code', $q)->where('is_visible', true)
            ->whereHas('item', fn (Builder $i) => self::public($i))->with('item')->get();
        if ($bySupplier->pluck('item_id')->unique()->count() === 1) {
            return ['redirect' => Storefront::itemUrl($bySupplier->first()->item), 'kind' => 'supplier'];
        }
        if ($bySupplier->isNotEmpty()) {
            return ['query' => Storefront::query()->whereIn('items.id', $bySupplier->pluck('item_id')), 'q' => $q, 'kind' => 'supplier'];
        }

        // 3) مقاس كاوتش
        // (01 §11) المقاس ← "اختار لعربيتك" والمقاس مكتوب · لو مقفولة ← حاسبة المقاسات · لو مقفولة ← قسم الكاوتش
        if (preg_match('~(\d{3})\s*[/\\\\\-\s]\s*(\d{2})\s*(?:Z?R|-|/|\s)?\s*(\d{2})~iu', $q, $m)) {
            // STEP 25: "اختار لعربيتك" والمقاس مكتوب (01 §11)
            if (\Illuminate\Support\Facades\Route::has('fitment') && rescue(fn () => TireMath::settings()->finder_enabled, false, false)) {
                return ['redirect' => route('fitment', ['size' => "{$m[1]}/{$m[2]}R{$m[3]}"]), 'kind' => 'size'];
            }
            if (\Illuminate\Support\Facades\Route::has('fitment.calculator') && rescue(fn () => TireMath::settings()->tools_enabled, false, false) && ! \Modules\Catalog\Support\Fitment\Widget::toolsLocked()) {   // FIX-137
                return ['redirect' => route('fitment.calculator', ['size' => "{$m[1]}/{$m[2]}R{$m[3]}"]), 'kind' => 'size'];
            }
            if ($url = self::categoryWith('tires', ['tire_width' => $m[1], 'tire_ratio' => $m[2], 'tire_diameter' => $m[3]])) {
                return ['redirect' => $url, 'kind' => 'size'];
            }
        }

        // 4) جنوط: PCD أو قطر
        if (preg_match('~\b(\d)\s*[xX×*]\s*(\d{3}(?:\.\d)?)\b~u', $q, $m)
            && ($url = self::categoryWith('rims', ['pcd' => $m[1] . 'x' . $m[2]]))) {
            return ['redirect' => $url, 'kind' => 'pcd'];
        }
        if (preg_match('~^(?:R|جنط|جنوط)\s*(1[2-9]|2[0-4])$~iu', $q, $m) && ($url = self::categoryWith('rims', ['rim_diameter' => $m[1]]))) {
            return ['redirect' => $url, 'kind' => 'rim'];
        }

        // 5) بالاسم
        $words = array_slice(array_filter(explode(' ', $q), fn ($w) => mb_strlen($w) > 1), 0, 6);
        $query = Storefront::query();
        foreach ($words as $w) {
            // CLOSE-3: المرادفات (جنط = جنوط = rim …) من اللوحة ← السيو ← مرادفات البحث
            $alts = rescue(fn () => \Modules\Catalog\Models\SearchSynonym::expand($w), [$w], false);
            $query->where(function (Builder $x) use ($alts) {
                foreach ($alts as $alt) {
                    $like = '%' . addcslashes($alt, '%_\\') . '%';
                    $x->orWhere('title', 'like', $like)->orWhere('code', 'like', $like)
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like));
                }
            });
        }

        return ['query' => $query, 'q' => $q, 'kind' => 'name'];
    }

    /**
     * اقتراحات وانت بتكتب (CLOSE-3): أطقم بالاسم/الكود + أقسام — لحد 6 · من غير كود التاجر أبدًا
     * @return list<array{t:string, u:string, s:?string}>
     */
    public static function suggest(string $raw): array
    {
        $q = trim(preg_replace('/\s+/u', ' ', Phone::digits($raw)));
        if (mb_strlen($q) < 2) {
            return [];
        }
        $out = [];
        foreach (Category::query()->where('is_visible', true)->where('name', 'like', '%' . addcslashes($q, '%_\\') . '%')->limit(2)->get() as $c) {
            $out[] = ['t' => $c->name, 'u' => Storefront::categoryUrl($c), 's' => t('store.search.sugg_cat', 'قسم')];
        }
        $r = self::route($q);
        if (isset($r['query']) && ($r['kind'] ?? '') === 'name') {
            foreach ($r['query']->latest('published_at')->limit(6 - count($out))->get() as $i) {
                $out[] = ['t' => $i->title, 'u' => Storefront::itemUrl($i), 's' => $i->code];
            }
        } elseif (isset($r['redirect']) && ($r['kind'] ?? '') !== 'supplier') {
            $out[] = ['t' => $q, 'u' => $r['redirect'], 's' => t('store.search.sugg_go', 'افتح ←')];
        }

        return array_slice($out, 0, 6);
    }

    private static function public(Builder $i): Builder
    {
        return $i->whereIn('status', Storefront::PUBLIC_STATUSES)->where('is_training', false);
    }

    private static function categoryWith(string $key, array $filters): ?string
    {
        $cat = Category::query()->where('key', $key)->where('is_visible', true)->first();

        return $cat ? Storefront::categoryUrl($cat) . '?' . http_build_query(['f' => $filters]) : null;
    }
}
