<?php

namespace Modules\Catalog\Filament\Resources\Items\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Support\Inspection;
use Modules\Catalog\Support\ItemAttributes;

class EditItem extends EditRecord
{
    use SavesItemExtras;

    protected static string $resource = ItemResource::class;

    public function getSubheading(): ?string
    {
        return $this->record->code . ' · ' . ($this->record->category?->fullName() ?? '');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['attrs'] = ItemAttributes::load($this->record);
        $data['insp'] = Inspection::load($this->record);

        $dv = $this->record->defaultVariant;
        if ($dv) {
            $data['dv'] = $dv->only(['supplier_id', 'supplier_code', 'storage_location_id', 'stock_qty', 'low_stock_threshold']);
            $data['dv']['stock_qty'] = (float) $data['dv']['stock_qty'];
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->pullExtras($data);
    }

    protected function afterSave(): void
    {
        $this->saveExtras($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            ...array_filter([\Modules\System\Support\Help::fieldAction('catalog.item.review')?->label('المراجعة إزاي؟')->button()->outlined()]),   // FIX-57: ⓘ
            ItemResource::submitAction(),
            ItemResource::approveAction(),
            ItemResource::returnAction(),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
