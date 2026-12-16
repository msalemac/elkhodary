<?php

namespace Modules\Booking\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Booking\Models\BookingDay;
use Modules\Booking\Settings\BookingSettings;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;

/** 📅 الإعدادات ← الحجز أونلاين (B-1) */
class ManageBooking extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = BookingSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'الحجز أونلاين';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('calendar-check');
    }

    public static function getNavigationSort(): ?int
    {
        return 33;
    }

    public function getTitle(): string
    {
        return 'الحجز أونلاين';
    }

    public function getSubheading(): ?string
    {
        return 'موديول مقفول: لما تشغّله تظهر صفحة /booking وزرار "احجز ميعاد" في صفحات الخدمات، و"الحجوزات" و"أيام الحجز" في العملاء. ده طلب حجز — المركز بيكلّم العميل يأكد.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Toggle::make('enabled')->label('الحجز أونلاين شغال')->inline(false)->withHelp('booking.enabled'),
                Toggle::make('allow_today')->label('العميل يقدر يحجز لنفس اليوم')->inline(false),
            ]),
            Section::make('الأيام والسعة')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('default_capacity')->label('السعة الافتراضية لليوم')->numeric()->minValue(0)->maxValue(500)->required()->suffix('عربية')->withHelp('booking.capacity'),
                TextInput::make('days_ahead')->label('العميل يحجز لحد كام يوم قدّام')->numeric()->minValue(1)->maxValue(60)->required()->suffix('يوم'),
                CheckboxList::make('closed_weekdays')->label('أيام الإجازة الأسبوعية')->options(BookingDay::WEEKDAYS)->columns(['default' => 2, 'md' => 7])->columnSpanFull()
                    ->helperText('بتتطبق على الأيام الجديدة في "أيام الحجز" — وتقدر تفتح أو تقفل أي يوم بعينه من هناك.'),
            ]),
            Section::make('الرسايل')->schema([
                Textarea::make('intro')->label('سطر فوق فورم الحجز')->rows(2)->maxLength(300),
                Textarea::make('confirm_template')->label('رسالة التأكيد (واتساب)')->rows(3)->maxLength(500)->withHelp('booking.confirm_template')
                    ->helperText('{name} الاسم · {when} الميعاد · {services} الخدمات · {car} العربية · {number} رقم الحجز'),
            ]),
        ]);
    }
}
