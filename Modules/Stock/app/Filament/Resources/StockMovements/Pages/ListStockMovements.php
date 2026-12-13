<?php

namespace Modules\Stock\Filament\Resources\StockMovements\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Stock\Filament\Resources\StockMovements\StockMovementResource;

class ListStockMovements extends ListRecords
{
    protected static string $resource = StockMovementResource::class;

    public function getSubheading(): ?string
    {
        return 'دفتر للقراءة بس — أي تغيير في الكميات بييجي من فاتورة أو بيعة أو مرتجع أو حجز أو جرد. الرصيد = مجموع الوارد والصرف والتسوية والمرتجع.';
    }
}
