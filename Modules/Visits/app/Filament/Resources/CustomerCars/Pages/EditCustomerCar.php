<?php

namespace Modules\Visits\Filament\Resources\CustomerCars\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Visits\Filament\Resources\CustomerCars\CustomerCarResource;
use Modules\Visits\Filament\Resources\Visits\VisitResource;

class EditCustomerCar extends EditRecord
{
    protected static string $resource = CustomerCarResource::class;

    public function getSubheading(): ?string
    {
        $car = $this->getRecord()->car;

        return $car ? 'مربوطة ببيانات "اختار لعربيتك": ' . $car->label() . ($car->oeLabel() ? ' — ' . $car->oeLabel() : '') : 'مش لاقيين العربية دي في بيانات "اختار لعربيتك" — راجع الموديل والسنة.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('visit')->label('زيارة جديدة')->icon('heroicon-o-plus')->color('success')
                ->url(fn () => VisitResource::getUrl('create', ['car' => $this->getRecord()->id])),
            DeleteAction::make(),
        ];
    }
}
