<?php

namespace Modules\Reports\Filament\Resources\PriceModeDevices\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Modules\Reports\Filament\Resources\PriceModeDevices\PriceModeDeviceResource;

class ManagePriceModeDevices extends ManageRecords
{
    protected static string $resource = PriceModeDeviceResource::class;

    public function getSubheading(): ?string
    {
        return 'الأجهزة بتتسجّل من الإعدادات ← وضع الأسعار ← "سجّل الجهاز ده" (وإنت فاتح من الجهاز نفسه). مهمة بس لو "أجهزة المعرض بس" مفعّلة.';
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('settings')->label('الإعدادات')->icon('heroicon-o-cog-6-tooth')->color('gray')
            ->url(fn () => \Modules\Reports\Filament\Pages\ManagePriceMode::getUrl())];
    }
}
