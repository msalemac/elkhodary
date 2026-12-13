<?php

namespace Modules\Reports\Filament\Resources\PriceModePins\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Hash;
use Modules\Reports\Filament\Resources\PriceModePins\PriceModePinResource;

class ManagePriceModePins extends ManageRecords
{
    protected static string $resource = PriceModePinResource::class;

    public function getSubheading(): ?string
    {
        return 'كل موظف ليه رمز مختلف (الدخول بالرمز بس من غير اسم). الرمز مش بيتعرض تاني — لو اتنسى اعمل واحد جديد.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')->label('الإعدادات')->icon('heroicon-o-cog-6-tooth')->color('gray')
                ->url(fn () => \Modules\Reports\Filament\Pages\ManagePriceMode::getUrl()),
            CreateAction::make()->label('رمز لموظف')
                ->mutateDataUsing(function (array $data) {
                    PriceModePinResource::checkPin($data['pin'], null);
                    $out = ['user_id' => $data['user_id'], 'pin_hash' => Hash::make($data['pin']), 'is_active' => true, 'set_by' => auth()->id()];
                    rescue(fn () => activity('price_mode')->causedBy(auth()->user())->log('رمز وضع أسعار جديد لموظف #' . $data['user_id']), report: false);

                    return $out;
                }),
        ];
    }
}
