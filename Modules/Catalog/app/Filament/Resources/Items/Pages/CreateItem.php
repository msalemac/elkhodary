<?php

namespace Modules\Catalog\Filament\Resources\Items\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Support\ItemAttributes;

class CreateItem extends CreateRecord
{
    use SavesItemExtras;

    protected static string $resource = ItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->pullExtras($data);
    }

    protected function afterCreate(): void
    {
        $this->saveExtras($this->record);
    }

    /** بعد الإضافة ← التعديل (عشان النسخ والصور) */
    protected function getRedirectUrl(): string
    {
        $hasAxes = ItemAttributes::forCategory($this->record->primary_category_id, true)->isNotEmpty();

        return $this->getResource()::getUrl('edit', ['record' => $this->record]) . ($hasAxes ? '#variants' : '');
    }
}
