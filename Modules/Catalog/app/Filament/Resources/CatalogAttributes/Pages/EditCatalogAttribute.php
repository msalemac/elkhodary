<?php

namespace Modules\Catalog\Filament\Resources\CatalogAttributes\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Catalog\Filament\Resources\CatalogAttributes\CatalogAttributeResource;

class EditCatalogAttribute extends EditRecord
{
    protected static string $resource = CatalogAttributeResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
