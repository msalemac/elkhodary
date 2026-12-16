<?php

namespace Modules\Visits\Filament\Resources\CustomerCars\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Visits\Filament\Resources\CustomerCars\CustomerCarResource;

class ListCustomerCars extends ListRecords
{
    protected static string $resource = CustomerCarResource::class;

    public function getSubheading(): ?string
    {
        return 'دوّر بالموبايل أو اللوحة. الأحمر = جه ميعاد الضبط الجاي — ابعتله واتساب من "المزيد".';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('عربية جديدة')];
    }
}
