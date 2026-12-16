<?php

namespace Modules\Booking\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Modules\Booking\Models\BookingDay;
use Modules\Booking\Settings\BookingSettings;
use Modules\System\Support\Help;
use Modules\System\Support\Nav;

/** 📆 أيام الحجز (B-1): سعة كل يوم يدوي — كام عربية نقبل حجزها، وتقفل يوم بعينه */
class BookingDays extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'booking::filament.days';

    protected static ?string $slug = 'booking-days';

    public static function shouldRegisterNavigation(): bool
    {
        return BookingSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'أيام الحجز';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('calendar-dots');
    }

    public static function getNavigationSort(): ?int
    {
        return 39;
    }

    public function getTitle(): string
    {
        return 'أيام الحجز والسعة';
    }

    public function getSubheading(): ?string
    {
        $s = BookingSettings::get();

        return 'اكتب كام عربية تقبل حجزها في كل يوم (فاضي = ' . ($s?->default_capacity ?? 0) . ' من الإعدادات)، أو اقفل اليوم. العميل بيشوف بس الأيام اللي لسه فيها مكان. التغيير بيتحفظ على طول.';
    }

    public function mount(): void
    {
        BookingDay::ensureAhead(max(14, (int) (BookingSettings::get()?->days_ahead ?? 14)) + 7);
    }

    protected function getHeaderActions(): array
    {
        return [...array_filter([Help::fieldAction('booking.days')?->label('أظبطها إزاي؟')->button()->outlined()])];
    }

    public function table(Table $table): Table
    {
        $default = (int) (BookingSettings::get()?->default_capacity ?? 0);

        return $table
            ->query(BookingDay::query()->where('date', '>=', today()->toDateString())->where('date', '<=', today()->addDays(45)->toDateString()))
            ->defaultSort('date')
            ->paginated([14, 31])
            ->defaultPaginationPageOption(14)
            ->columns([
                TextColumn::make('date')->label('اليوم')->weight('bold')
                    ->formatStateUsing(fn (BookingDay $record) => BookingDay::label($record->date))
                    ->color(fn (BookingDay $record) => $record->closed ? 'gray' : null),
                TextInputColumn::make('capacity')->label('السعة')->type('number')->placeholder((string) $default)
                    ->rules(['nullable', 'integer', 'min:0', 'max:500'])
                    ->extraAttributes(['style' => 'width:7rem']),
                ToggleColumn::make('closed')->label('مقفول'),
                TextColumn::make('booked')->label('محجوز')
                    ->state(fn (BookingDay $record) => BookingDay::booked($record->date))
                    ->badge()->color(fn (BookingDay $record, $state) => $state >= ($record->capacity ?? $default) ? 'danger' : 'gray'),
                TextColumn::make('left')->label('فاضل')
                    ->state(fn (BookingDay $record) => BookingDay::stateFor($record->date, $record)['left'])
                    ->color(fn ($state) => $state ? 'success' : 'danger'),
                TextInputColumn::make('note')->label('ملاحظة للعميل')->placeholder('مثلًا: لحد الساعة 3')->rules(['nullable', 'max:200']),
            ]);
    }
}
