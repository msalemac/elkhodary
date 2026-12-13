<?php

namespace Modules\Stock\Filament\Resources\Reservations\Pages;

use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Exceptions\Halt;
use Modules\Stock\Filament\Resources\Reservations\ReservationResource;
use Modules\Stock\Support\SalesService;

class ManageReservations extends ManageRecords
{
    protected static string $resource = ReservationResource::class;

    public function getSubheading(): ?string
    {
        return 'المحجوز بيقل من "المتاح" في المعرض والمستشار — وبيتفك لوحده بعد المدة (الـ cron كل 10 دقايق).';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('حجز جديد')
                ->using(function (array $data) {
                    try {
                        return SalesService::reserve((int) $data['variant_id'], (float) $data['qty'], $data);
                    } catch (\RuntimeException $e) {
                        Notification::make()->danger()->title('ما اتحجزش')->body($e->getMessage())->send();

                        throw new Halt;
                    }
                }),
        ];
    }
}
