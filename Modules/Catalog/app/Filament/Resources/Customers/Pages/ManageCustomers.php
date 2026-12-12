<?php

namespace Modules\Catalog\Filament\Resources\Customers\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\Customers\CustomerResource;

class ManageCustomers extends ManageRecords
{
    protected static string $resource = CustomerResource::class;

    public function getSubheading(): ?string
    {
        return 'كل رقم بيتواصل من الموقع بيتسجّل هنا لوحده — نفس الرقم = نفس العميل.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('إضافة عميل')];
    }
}
