<?php

namespace Modules\Catalog\Filament\Resources\Cars\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Catalog\Filament\Resources\Cars\CarResource;

class CreateCar extends CreateRecord
{
    protected static string $resource = CarResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['source' => 'manual', 'is_locked' => true];
    }
}
