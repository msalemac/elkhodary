<?php

namespace Modules\Stock\Support;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\ItemUnit;
use Modules\Catalog\Models\ItemVariant;

/** 🔎 اختيار النسخة في الفواتير والبيع (P-2) — بكودنا أو كود التاجر أو الاسم · كود التاجر بيظهر في اللوحة بس */
final class VariantPicker
{
    /** @return array<int, string> */
    public static function search(string $q, ?int $supplierId = null, int $limit = 30): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';

        return ItemVariant::query()->with('item:id,code,title')
            ->join('items', 'items.id', '=', 'item_variants.item_id')->whereNull('items.deleted_at')
            ->where(fn ($w) => $w->where('item_variants.sku', 'like', $like)->orWhere('item_variants.supplier_code', 'like', $like)
                ->orWhere('items.title', 'like', $like)->orWhere('items.code', 'like', $like))
            ->orderByRaw('CASE WHEN item_variants.supplier_id = ? AND item_variants.supplier_code = ? THEN 0 WHEN item_variants.sku = ? THEN 1 ELSE 2 END', [$supplierId ?? 0, $q, strtoupper($q)])
            ->select('item_variants.*')->limit($limit)->get()
            ->mapWithKeys(fn (ItemVariant $v) => [$v->id => self::text($v)])->all();
    }

    public static function label(?int $id): ?string
    {
        $v = $id ? ItemVariant::withTrashed()->with('item:id,code,title')->find($id) : null;

        return $v ? self::text($v) : null;
    }

    private static function text(ItemVariant $v): string
    {
        return $v->sku . ' — ' . ($v->item?->title ?? '؟') . ($v->supplier_code ? ' · كود التاجر: ' . $v->supplier_code : '')
            . ' · رصيد ' . rtrim(rtrim(number_format((float) $v->stock_qty, 3, '.', ''), '0'), '.');
    }

    /** وحدات الصنف اللي تنفع للشراء/البيع: [id => "علبة (×4)"] — فاضي = الوحدة الأساسية بس */
    public static function units(?int $variantId, string $for = 'purchasable'): array
    {
        if (! $variantId) {
            return [];
        }
        $itemId = DB::table('item_variants')->where('id', $variantId)->value('item_id');

        return ItemUnit::query()->where('item_id', $itemId)->where($for, true)->orderBy('sort_order')->get()
            ->mapWithKeys(fn (ItemUnit $u) => [$u->id => $u->name . ((float) $u->factor != 1 ? ' (×' . rtrim(rtrim((string) $u->factor, '0'), '.') . ')' : '')])->all();
    }

    public static function factor(?int $unitId): float
    {
        return $unitId ? max(0.001, (float) (ItemUnit::find($unitId)?->factor ?? 1)) : 1.0;
    }
}
