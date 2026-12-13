<?php

namespace Modules\Stock\Filament\Resources\PurchaseInvoices\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Stock\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;

class CreatePurchaseInvoice extends CreateRecord
{
    protected static string $resource = PurchaseInvoiceResource::class;

    protected function afterCreate(): void
    {
        $this->record->recalc();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
