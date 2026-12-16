<?php

namespace Modules\Booking\Filament\Resources\Bookings\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Booking\Filament\Resources\Bookings\BookingResource;
use Modules\Booking\Models\Booking;

class EditBooking extends EditRecord
{
    protected static string $resource = BookingResource::class;

    public function getSubheading(): ?string
    {
        $b = $this->getRecord();

        return (Booking::STATUSES[$b->status] ?? $b->status) . ' · ' . $b->whenLabel() . ($b->carLabel() ? ' · ' . $b->carLabel() : '');
    }

    protected function getHeaderActions(): array
    {
        return [
            BookingResource::confirmAction(),
            BookingResource::doneAction(),
            Action::make('wa')->label('واتساب')->icon('heroicon-o-chat-bubble-left-right')->color('gray')->url(fn () => $this->getRecord()->whatsapp(), true),
            DeleteAction::make(),
        ];
    }
}
