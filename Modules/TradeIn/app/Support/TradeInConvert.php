<?php

namespace Modules\TradeIn\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Models\Item;
use Modules\TradeIn\Models\TradeIn;

/** 📦 طلب مقبول ← صنف "مسودة" استيراد (L-1) — الموظف بيكمّل الفحص والسعر والنشر من الأصناف */
final class TradeInConvert
{
    public static function toDraft(TradeIn $t): Item
    {
        $catKey = $t->kind === 'tires' ? 'tires' : 'rims';
        $category = DB::table('categories')->where('key', $catKey)->value('id');
        $condition = DB::table('conditions')->where('key', 'import')->value('id') ?: DB::table('conditions')->orderBy('sort_order')->value('id');
        if (! $category || ! $condition) {
            throw new \RuntimeException('قسم "' . $catKey . '" أو حالة "استيراد" مش موجودين.');
        }

        return DB::transaction(function () use ($t, $category, $condition) {
            $item = Item::create([
                'primary_category_id' => $category, 'condition_id' => $condition,
                'title' => trim((TradeIn::KINDS[$t->kind] ?? '') . ' ' . $t->size . ($t->brand ? ' ' . $t->brand : '')),
                'status' => 'draft', 'sale_mode' => 'set_only', 'set_size' => $t->qty,
                'internal_notes' => "من طلب بيع {$t->number} — {$t->name} {$t->phone} · اتشرى بـ " . number_format((float) $t->offer_price) . " ج\n" . (string) $t->notes,
            ]);
            // الصور: بتتنسخ لمكتبة صور الصنف (الأصل بيفضل في الطلب)
            foreach ((array) $t->photos as $p) {
                if (Storage::disk('local')->exists($p)) {
                    rescue(fn () => $item->addMediaFromDisk($p, 'local')->preservingOriginal()->toMediaCollection('images'), report: false);
                }
            }
            $t->forceFill(['status' => 'converted', 'item_id' => $item->id])->save();

            return $item;
        });
    }
}
