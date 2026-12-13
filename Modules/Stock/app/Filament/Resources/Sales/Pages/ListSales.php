<?php

namespace Modules\Stock\Filament\Resources\Sales\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Stock\Filament\Resources\Sales\SaleResource;

class ListSales extends ListRecords
{
    protected static string $resource = SaleResource::class;

    public function getSubheading(): ?string
    {
        return 'البيعة بتصرف من المخزون (الأقدم الأول) وبتحفظ التكلفة بالتلات طرق. التصحيح = مرتجع من صفحة البيعة.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('بيعة جديدة')];
    }
}
