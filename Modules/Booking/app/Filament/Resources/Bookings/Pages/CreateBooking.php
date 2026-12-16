<?php

namespace Modules\Booking\Filament\Resources\Bookings\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Booking\Filament\Resources\Bookings\BookingResource;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['source' => 'phone', 'handled_by' => auth()->id()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
