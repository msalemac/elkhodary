<?php

namespace Modules\Stock\Filament\Resources\PurchaseInvoices\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Stock\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;

class ListPurchaseInvoices extends ListRecords
{
    protected static string $resource = PurchaseInvoiceResource::class;

    public function getSubheading(): ?string
    {
        return 'المسودة ما بتأثرش على المخزون — "رحّل" بيضيف الكميات ويعمل دفعة بالتكلفة الصافية.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('فاتورة جديدة')];
    }
}
