<?php

namespace Modules\TradeIn\Filament\Resources\TradeIns\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\TradeIn\Filament\Resources\TradeIns\TradeInResource;

class EditTradeIn extends EditRecord
{
    protected static string $resource = TradeInResource::class;

    public function getTitle(): string
    {
        return 'طلب بيع ' . $this->record->number;
    }

    protected function getHeaderActions(): array
    {
        return [TradeInResource::whatsappAction(), TradeInResource::convertAction()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === 'offered' && ! $this->record->offered_at) {
            $data['offered_at'] = now();
        }
        $data['handled_by'] = $this->record->handled_by ?: auth()->id();

        return $data;
    }
}
