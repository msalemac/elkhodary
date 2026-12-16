<?php

namespace Modules\Visits\Filament\Resources\CustomerCars\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Visits\Filament\Resources\CustomerCars\CustomerCarResource;

class CreateCustomerCar extends CreateRecord
{
    protected static string $resource = CustomerCarResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
