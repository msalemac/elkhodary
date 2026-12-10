<?php

namespace Modules\Catalog\Filament\Resources\CatalogAttributes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Catalog\Filament\Resources\CatalogAttributes\CatalogAttributeResource;

class ListCatalogAttributes extends ListRecords
{
    protected static string $resource = CatalogAttributeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('إضافة خاصية')];
    }
}
