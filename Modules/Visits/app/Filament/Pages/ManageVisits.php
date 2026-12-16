<?php

namespace Modules\Visits\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;
use Modules\Visits\Settings\VisitsSettings;

/** 🚗 الإعدادات ← سجل العربية والزيارات (V-1) — تشغيل/إيقاف + الضبط الجاي + التقرير */
class ManageVisits extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = VisitsSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'سجل العربية والزيارات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('car-profile');
    }

    public static function getNavigationSort(): ?int
    {
        return 32;
    }

    public function getTitle(): string
    {
        return 'سجل العربية والزيارات';
    }

    public function getSubheading(): ?string
    {
        return 'موديول مقفول: لما تشغّله تظهر "عربيات العملاء" و"الزيارات" في العملاء، وتشتغل تقارير /r/... للعملاء. الإيقاف بيخبّيهم والبيانات بتفضل.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Toggle::make('enabled')->label('الموديول شغال')->inline(false)->withHelp('visits.enabled'),
                Toggle::make('show_readings')->label('قراءات Hunter تظهر في تقرير العميل')->inline(false),
            ]),
            Section::make('الضبط الجاي (افتراضي)')->columns(['default' => 1, 'md' => 3])->schema([
                TextInput::make('next_months')->label('بعد كام شهر')->numeric()->minValue(1)->maxValue(24)->required()->withHelp('visits.next_due'),
                TextInput::make('next_km')->label('أو بعد كام كيلو')->numeric()->minValue(500)->maxValue(50000)->step(500)->required()->suffix('كم'),
                Select::make('toe_unit')->label('وحدة التو (Toe)')->options(['deg' => 'درجات °', 'mm' => 'مللي mm'])->required()->native(false)->withHelp('visits.toe_unit'),
            ]),
            Section::make('تذكيرات الضبط')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('remind_days')->label('يظهر في التذكيرات قبل الميعاد بكام يوم')->numeric()->minValue(0)->maxValue(60)->required()->suffix('يوم')->withHelp('visits.remind_days'),
                Toggle::make('feed_fitment')->label('المقاس الأصلي من العربيات يكمّل "اختار لعربيتك"')->inline(false)->withHelp('visits.feed_fitment'),
                Textarea::make('remind_template')->label('رسالة التذكير')->rows(2)->maxLength(400)->columnSpanFull()->withHelp('visits.remind_template')
                    ->helperText('{name} اسم العميل · {car} العربية · {date} آخر زيارة · {km} العداد الجاي'),
            ]),
            Section::make('تقرير العميل')->schema([
                Textarea::make('report_note')->label('سطر في آخر التقرير')->rows(2)->maxLength(300),
                Textarea::make('wa_template')->label('رسالة واتساب مع اللينك')->rows(2)->maxLength(400)->withHelp('visits.wa_template')
                    ->helperText('{name} اسم العميل · {car} العربية · {date} التاريخ · {link} لينك التقرير (لازم يكون موجود)'),
            ]),
        ]);
    }
}
