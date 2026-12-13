<?php

namespace Modules\Services\Filament\Resources\FaqCategories\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Services\Filament\Resources\FaqCategories\FaqCategoryResource;

class ManageFaqCategories extends ManageRecords
{
    protected static string $resource = FaqCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('قسم جديد')];
    }
}
