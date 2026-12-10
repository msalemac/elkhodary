<?php

namespace Modules\Catalog\Filament\Resources\Conditions\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\Conditions\ConditionResource;

class ManageConditions extends ManageRecords
{
    protected static string $resource = ConditionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('إضافة حالة')];
    }
}
