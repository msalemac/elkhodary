<?php

namespace Modules\Catalog\Filament\Resources\StorageLocations\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\StorageLocations\StorageLocationResource;

class ManageStorageLocations extends ManageRecords
{
    protected static string $resource = StorageLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('إضافة مكان')];
    }
}
