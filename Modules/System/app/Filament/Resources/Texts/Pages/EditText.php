<?php

namespace Modules\System\Filament\Resources\Texts\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\System\Filament\Resources\Texts\TextResource;

class EditText extends EditRecord
{
    protected static string $resource = TextResource::class;

    protected ?string $valueBefore = null;

    protected function beforeSave(): void
    {
        $this->valueBefore = $this->record->value;
    }

    protected function afterSave(): void
    {
        if ($this->valueBefore === $this->record->value) {
            return;
        }

        activity('texts')->performedOn($this->record)->causedBy(auth()->user())
            ->withProperties(['changes' => ['value' => ['old' => $this->valueBefore, 'new' => $this->record->value]]])
            ->log('تعديل نص: ' . $this->record->key);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
