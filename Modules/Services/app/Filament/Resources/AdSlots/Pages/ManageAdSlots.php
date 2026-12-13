<?php

namespace Modules\Services\Filament\Resources\AdSlots\Pages;

use Filament\Resources\Pages\ManageRecords;
use Modules\Services\Filament\Resources\AdSlots\AdSlotResource;

class ManageAdSlots extends ManageRecords
{
    protected static string $resource = AdSlotResource::class;

    public function getSubheading(): ?string
    {
        return '4 أماكن محجوزة في الموقع — كلها مقفولة لحد ما تفعّل واحد وتحط صورته. صورة ورابط بس (من غير أكواد) عشان الأمان.';
    }
}
