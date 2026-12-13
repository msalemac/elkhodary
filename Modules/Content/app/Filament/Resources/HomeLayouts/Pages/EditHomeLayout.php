<?php

namespace Modules\Content\Filament\Resources\HomeLayouts\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Modules\Content\Filament\Resources\HomeLayouts\HomeLayoutResource;
use Modules\Content\Models\HomeLayout;

class EditHomeLayout extends EditRecord
{
    protected static string $resource = HomeLayoutResource::class;

    public function getSubheading(): ?string
    {
        return $this->record->is_published ? '🟢 دي النسخة المنشورة — أي حفظ بيظهر للعملاء على طول' : 'مش منشورة — احفظ وعاين، وبعدين "انشر"';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('معاينة')->icon('heroicon-o-eye')->color('gray')
                ->url(fn (HomeLayout $record) => route('home', ['preview' => $record->id]), shouldOpenInNewTab: true),
            // H-3: معاينة كمبيوتر/تابلت/موبايل
            Action::make('devices')->label('معاينة بالأجهزة')->icon('heroicon-o-device-phone-mobile')->color('gray')
                ->url(fn (HomeLayout $record) => \Modules\Content\Filament\Pages\HomeDevices::getUrl(['layout' => $record->id])),
            HomeLayoutResource::publishAction(),
            HomeLayoutResource::duplicateAction(),
        ];
    }
}
