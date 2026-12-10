<?php

namespace Modules\Catalog\Filament\Resources\CatalogAttributes\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Catalog\Filament\Resources\CatalogAttributes\CatalogAttributeResource;

class CreateCatalogAttribute extends CreateRecord
{
    protected static string $resource = CatalogAttributeResource::class;
}
