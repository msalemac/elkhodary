<?php

namespace Modules\Stock\Filament\Resources\StockBalances\Pages;

use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Modules\Stock\Filament\Pages\VariantCard;
use Modules\Stock\Filament\Resources\StockBalances\StockBalanceResource;

class ListStockBalances extends ListRecords
{
    protected static string $resource = StockBalanceResource::class;

    public function getSubheading(): ?string
    {
        $n = (int) DB::table('item_variants')->whereNull('deleted_at')->where('stock_qty', '>', 0)->count();
        $value = VariantCard::canAccess()
            ? (float) DB::table('item_variants')->join('variant_cost_stats as v', 'v.variant_id', '=', 'item_variants.id')->whereNull('item_variants.deleted_at')
                ->where('item_variants.stock_qty', '>', 0)->selectRaw('SUM(item_variants.stock_qty * v.avg_cost) as t')->value('t')
            : null;

        return "{$n} نسخة عندها رصيد"
            . ($value !== null ? ' · قيمة المخزون بالمتوسط: ' . number_format($value, 2) . ' ج' : '')
            . ' · قلة مخزون: ' . StockBalanceResource::lowCount()
            . ' — "جرد" بيسجّل الفرق كتسوية بسببها.';
    }
}
