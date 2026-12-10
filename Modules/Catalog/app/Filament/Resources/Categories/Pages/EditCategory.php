<?php

namespace Modules\Catalog\Filament\Resources\Categories\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Catalog\Filament\Resources\Categories\CategoryResource;
use Modules\Catalog\Models\Category;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    public function getSubheading(): ?string
    {
        return $this->record->parent ? $this->record->fullName() : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn (Category $record) => CategoryResource::canDelete($record)),
        ];
    }
}
