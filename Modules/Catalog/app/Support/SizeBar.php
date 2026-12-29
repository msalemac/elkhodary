<?php

namespace Modules\Catalog\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Category;

/**
 * FIX-128: "اختار مقاسك" — أزرار كبيرة بالمقاس الأساسي (القطر) فوق صفحة القسم، وبعد ما يختار:
 * أزرار الخطوة التانية (PCD للجنوط · العرض/النسبة للكاوتش). الضغطة = نفس فلتر الصفحة f[key][]=v (رابط يتبعت ويتأرشف).
 */
class SizeBar
{
    /** @param array<string, array{attr: Attribute, options: array}> $filters  @param int[] $itemIds الأصناف المتاحة في القسم */
    public static function build(Request $request, Category $category, array $filters, array $itemIds): ?array
    {
        $cfg = $category->sizeBarConfig();
        $pKey = $cfg['primary'] ?? null;
        if (! $cfg || ! $pKey || ! isset($filters[$pKey]) || ! $itemIds) {
            return null;
        }
        $pAttr = $filters[$pKey]['attr'];
        $sKeys = array_values(array_filter((array) ($cfg['secondary'] ?? []), fn ($k) => isset($filters[$k]) && $k !== $pKey));
        $counts = ! empty($cfg['counts']);

        $f = (array) $request->query('f', []);
        $current = CategoryListing::values($f[$pKey] ?? null);
        $chosen = count($current) === 1 ? (string) $current[0] : null;
        $link = function (array $set) use ($request, $f, $pKey, $sKeys) {
            $q = $request->except(['page', 'f']);
            $nf = array_diff_key($f, array_flip(array_merge([$pKey], $sKeys)));
            foreach ($set as $k => $v) {
                $nf[$k] = [$v];
            }
            if ($nf) {
                $q['f'] = $nf;
            }

            return $request->url() . ($q ? '?' . http_build_query($q) : '');
        };

        $pVals = self::valuesByItem($pAttr, $itemIds);
        $primary = [];
        foreach ($filters[$pKey]['options'] as $value => $label) {
            $n = count(array_filter($pVals, fn ($vals) => in_array((string) $value, $vals, true)));
            $primary[] = ['value' => (string) $value, 'label' => self::short($pAttr, (string) $value, $label), 'count' => $counts ? $n : null,
                'on' => $chosen === (string) $value, 'url' => $chosen === (string) $value ? $link([]) : $link([$pKey => (string) $value])];
        }

        $secondary = [];
        if ($chosen !== null && $sKeys && ! empty($cfg['show_secondary'])) {
            $inSize = array_keys(array_filter($pVals, fn ($vals) => in_array($chosen, $vals, true)));
            $per = array_map(fn ($k) => self::valuesByItem($filters[$k]['attr'], $inSize), $sKeys);
            $combos = [];
            foreach ($inSize as $id) {
                // shortcut: أول قيمة لكل خاصية في الصنف (الصنف بمقاسات كتير بيظهر بأول واحد) — كفاية للجنوط والكاوتش
                $vals = array_map(fn ($m) => $m[$id][0] ?? null, $per);
                if (in_array(null, $vals, true)) {
                    continue;
                }
                $k = implode('|', $vals);
                $combos[$k] = ($combos[$k] ?? 0) + 1;
            }
            uksort($combos, fn ($a, $b) => strnatcmp($a, $b));
            $sel = array_map(fn ($k) => CategoryListing::values($f[$k] ?? null), $sKeys);
            foreach ($combos as $k => $n) {
                $vals = explode('|', $k);
                $on = $vals === array_map(fn ($s) => count($s) === 1 ? (string) $s[0] : null, $sel);
                $secondary[] = ['label' => implode('/', array_map(fn ($v, $key) => self::short($filters[$key]['attr'], $v, $filters[$key]['options'][$v] ?? $v), $vals, $sKeys)),
                    'count' => $counts ? $n : null, 'on' => $on,
                    'url' => $on ? $link([$pKey => $chosen]) : $link(array_merge([$pKey => $chosen], array_combine($sKeys, $vals)))];
            }
        }

        // FIX-130: الخصائص اللي الأزرار بتغطيها — بتستخبى من الفلتر الجانبي عشان ما تتكررش
        $keys = array_merge([$pKey], ! empty($cfg['show_secondary']) ? $sKeys : []);

        return ['keys' => $keys, 'title' => $pAttr->name, 'primary' => $primary, 'secondary' => $secondary, 'chosen' => $chosen,
            'secondaryTitle' => implode(' / ', array_map(fn ($k) => $filters[$k]['attr']->name, $sKeys)),
            'clear' => $chosen !== null ? $link([]) : null, 'style' => in_array($cfg['style'] ?? '', ['gradient', 'brand', 'rainbow'], true) ? $cfg['style'] : 'gradient'];
    }

    /** [item_id => [قيم]] من الصنف أو نسخه الظاهرة */
    private static function valuesByItem(Attribute $a, array $itemIds): array
    {
        $out = [];
        if (! $itemIds) {
            return $out;
        }
        $col = match ($a->type) { 'number' => 'v.value_number', 'select', 'multiselect' => 'o.value', default => 'v.value_text' };
        foreach (['item', 'variant'] as $kind) {
            $q = DB::table(($kind === 'item' ? 'item_attribute_values' : 'variant_attribute_values') . ' as v')->where('v.attribute_id', $a->id);
            if ($kind === 'item') {
                $q->whereIn('v.item_id', $itemIds)->addSelect('v.item_id as iid');
            } else {
                $q->join('item_variants as iv', 'iv.id', '=', 'v.variant_id')->whereIn('iv.item_id', $itemIds)
                    ->where('iv.is_visible', true)->whereNull('iv.deleted_at')->addSelect('iv.item_id as iid');
            }
            if (in_array($a->type, ['select', 'multiselect'], true)) {
                $q->join('attribute_options as o', 'o.id', '=', 'v.option_id');
            }
            foreach ($q->addSelect(DB::raw("{$col} as val"))->whereNotNull(DB::raw($col))->get() as $r) {
                $val = $a->type === 'number' ? CategoryListing::num($r->val) : (string) $r->val;
                $out[$r->iid][] = $val;
            }
        }

        return array_map(fn ($v) => array_values(array_unique($v)), $out);
    }

    /** الزرار من غير الوحدة الطويلة ("16 بوصة" ← "16") */
    private static function short(Attribute $a, string $value, string $label): string
    {
        return $a->type === 'number' ? $value : $label;
    }
}
