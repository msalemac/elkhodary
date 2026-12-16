<?php

namespace Modules\Visits\Filament\Resources\Visits\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Visits\Filament\Resources\Visits\VisitResource;
use Modules\Visits\Models\CustomerCar;

class CreateVisit extends CreateRecord
{
    protected static string $resource = VisitResource::class;

    /** من "زيارة جديدة" في صفحة العربية: ?car=ID */
    protected function afterFill(): void
    {
        $car = CustomerCar::query()->find((int) request()->query('car'));
        if ($car) {
            $this->form->fill(['customer_car_id' => $car->id, 'visited_at' => now(), 'odometer' => null]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'اتسجّلت الزيارة ✓ — ابعت التقرير للعميل من فوق';
    }
}
