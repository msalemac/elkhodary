<?php

namespace Modules\TradeIn\Filament\Resources\TradeIns\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\TradeIn\Filament\Resources\TradeIns\TradeInResource;

class ListTradeIns extends ListRecords
{
    protected static string $resource = TradeInResource::class;

    public function getSubheading(): ?string
    {
        return 'الطلبات من صفحة /sell-your-set — جديد ← بنقيّمه ← اتبعت عرض ← وافق ← حوّل لمسودة صنف.';
    }
}
