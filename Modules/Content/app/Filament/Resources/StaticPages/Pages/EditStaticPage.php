<?php

namespace Modules\Content\Filament\Resources\StaticPages\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Content\Filament\Resources\StaticPages\StaticPageResource;
use Modules\Content\Models\Page;

class EditStaticPage extends EditRecord
{
    protected static string $resource = StaticPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('عرض في الموقع')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->url(fn (Page $record) => $record->url(), shouldOpenInNewTab: true)
                ->visible(fn (Page $record) => $record->is_published),
            DeleteAction::make(),
        ];
    }
}
