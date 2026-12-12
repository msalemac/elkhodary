<?php

namespace Modules\Catalog\Support\Fitment;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Support\Storefront;

/**
 * 📦 المخزون الظاهر بمواصفاته (STEP 25 — 01 §9.5: الربط بالمواصفات المسجلة في خانات الصنف، مش بالكود).
 * كل صنف: القسم الجذري (tires / rims / accessories) + قيم الخصائص (الصنف + نسخه الظاهرة).
 * القيم: الأرقام زي ما هي (205 · 16 · 45) والاختيارات بقيمتها (5x114.3 · M12x1.5).
 * 🔒 مفيش تكلفة ولا تاجر هنا.
 */
final class StockIndex
{
    private static ?array $cache = null;

    private static array $rootOf = [];

    /** @return array<int, array{id:int, root:?string, item:Item, values:array<string,mixed>, variants:array<int,array{id:int,sku:string,values:array<string,mixed>}>}> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $items = Storefront::query()->get()->keyBy('id');
        if ($items->isEmpty()) {
            return self::$cache = [];
        }
        $ids = $items->keys()->all();

        $itemVals = DB::table('item_attribute_values as v')
            ->join('attributes as a', 'a.id', '=', 'v.attribute_id')
            ->leftJoin('attribute_options as o', 'o.id', '=', 'v.option_id')
            ->whereIn('v.item_id', $ids)
            ->get(['v.item_id', 'a.key', 'a.type', 'v.value_number', 'v.value_text', 'o.value as opt']);

        $varRows = DB::table('item_variants as iv')
            ->whereIn('iv.item_id', $ids)->where('iv.is_visible', true)->whereNull('iv.deleted_at')
            ->orderBy('iv.sort_order')->get(['iv.id', 'iv.item_id', 'iv.sku']);
        $varVals = $varRows->isEmpty() ? collect() : DB::table('variant_attribute_values as v')
            ->join('attributes as a', 'a.id', '=', 'v.attribute_id')
            ->leftJoin('attribute_options as o', 'o.id', '=', 'v.option_id')
            ->whereIn('v.variant_id', $varRows->pluck('id'))
            ->get(['v.variant_id', 'a.key', 'a.type', 'v.value_number', 'v.value_text', 'o.value as opt']);

        $out = [];
        foreach ($items as $id => $item) {
            $out[$id] = ['id' => $id, 'root' => self::rootKey($item->primary_category_id), 'item' => $item, 'values' => [], 'variants' => []];
        }
        foreach ($itemVals as $r) {
            $out[$r->item_id]['values'][$r->key] = self::val($r);
        }
        $byVariant = $varVals->groupBy('variant_id');
        foreach ($varRows as $v) {
            $vals = [];
            foreach ($byVariant[$v->id] ?? [] as $r) {
                $vals[$r->key] = self::val($r);
            }
            if ($vals) {
                $out[$v->item_id]['variants'][] = ['id' => $v->id, 'sku' => $v->sku, 'values' => $vals];
            }
        }

        return self::$cache = $out;
    }

    /** أصناف قسم جذري معيّن (tires / rims / accessories) */
    public static function root(string $key): array
    {
        return array_filter(self::all(), fn ($x) => $x['root'] === $key);
    }

    /** قيمة خاصية للصنف (من الصنف نفسه، أو من أول نسخة لو الصنف مالوش) */
    public static function get(array $x, string $key): mixed
    {
        return $x['values'][$key] ?? ($x['variants'][0]['values'][$key] ?? null);
    }

    private static function val(object $r): mixed
    {
        return match (true) {
            $r->opt !== null => (string) $r->opt,
            $r->value_number !== null => (float) $r->value_number,
            default => $r->value_text,
        };
    }

    private static function rootKey(?int $categoryId): ?string
    {
        if (! $categoryId) {
            return null;
        }

        return self::$rootOf[$categoryId] ??= (function () use ($categoryId) {
            $c = Category::find($categoryId);
            if (! $c) {
                return null;
            }
            $root = array_merge($c->ancestors(), [$c])[0];

            return $root->key ?: null;
        })();
    }

    /** "5x114.3" · "5X114,30" ← "5x114.3" */
    public static function pcd(?string $s): ?string
    {
        return $s ? Ankusi::pcd(str_replace(',', '.', $s)) : null;
    }
}
