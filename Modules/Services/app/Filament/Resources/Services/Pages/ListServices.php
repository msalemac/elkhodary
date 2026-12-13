<?php

namespace Modules\Services\Filament\Resources\Services\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Services\Filament\Resources\Services\ServiceResource;

class ListServices extends ListRecords
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()->label('خدمة جديدة')];
    }
}
