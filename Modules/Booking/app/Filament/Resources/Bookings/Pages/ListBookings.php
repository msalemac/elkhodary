<?php

namespace Modules\Booking\Filament\Resources\Bookings\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Booking\Filament\Pages\BookingDays;
use Modules\Booking\Filament\Resources\Bookings\BookingResource;
use Modules\Booking\Models\BookingDay;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    public function getSubheading(): ?string
    {
        $t = BookingDay::stateFor(today());
        $m = BookingDay::stateFor(today()->addDay());

        return "النهارده: {$t['booked']} من {$t['capacity']}" . ($t['closed'] ? ' (مقفول)' : '') . " · بكرة: {$m['booked']} من {$m['capacity']}" . ($m['closed'] ? ' (مقفول)' : '')
            . ' — الجديد بالأحمر: كلّم العميل و"أكّد" بالساعة.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('days')->label('أيام الحجز والسعة')->icon('heroicon-o-calendar-days')->color('gray')->url(BookingDays::getUrl()),
            CreateAction::make()->label('حجز بالتليفون'),
        ];
    }
}
