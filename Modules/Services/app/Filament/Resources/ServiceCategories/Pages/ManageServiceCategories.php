<?php

namespace Modules\Services\Filament\Resources\ServiceCategories\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Services\Filament\Resources\ServiceCategories\ServiceCategoryResource;

class ManageServiceCategories extends ManageRecords
{
    protected static string $resource = ServiceCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('قسم جديد')];
    }
}
