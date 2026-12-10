<?php

namespace Modules\Content\Filament\Resources\StaticPages\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Content\Filament\Resources\StaticPages\StaticPageResource;

class ListStaticPages extends ListRecords
{
    protected static string $resource = StaticPageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('إضافة صفحة')];
    }
}
