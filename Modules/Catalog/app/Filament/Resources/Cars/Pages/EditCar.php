<?php

namespace Modules\Catalog\Filament\Resources\Cars\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Catalog\Filament\Resources\Cars\CarResource;

/** أي تعديل يدوي ← 🔒 لوحده (02 §28) — إلا لو المستخدم شال القفل بنفسه في نفس الحفظ */
class EditCar extends EditRecord
{
    protected static string $resource = CarResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $wasLocked = (bool) $this->record->is_locked;
        $wantsUnlock = $wasLocked && ! ($data['is_locked'] ?? true);
        if (! $wantsUnlock) {
            $data['is_locked'] = true;
        }

        return $data;
    }
}
