<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\ContactSettings;
use Modules\System\Support\Nav;

class ManageContact extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = ContactSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'التواصل';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('address-book');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public function getTitle(): string
    {
        return 'إعدادات التواصل';
    }

    public function form(Schema $schema): Schema
    {
        $days = [
            'saturday' => 'السبت',
            'sunday' => 'الأحد',
            'monday' => 'الاثنين',
            'tuesday' => 'الثلاثاء',
            'wednesday' => 'الأربعاء',
            'thursday' => 'الخميس',
            'friday' => 'الجمعة',
        ];

        return $schema->components([
            Section::make('أرقام التليفون')
                ->description('أي عدد من الأرقام — كل رقم باسمه، ويظهر أو يختفي، وترتّبهم بالسحب')
                ->collapsible()
                ->schema([
                    Repeater::make('phones')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('label')->label('اسم الرقم')->placeholder('مثال: المركز')->required()->maxLength(50)->helperText('بيظهر للعميل في الموقع — مش اسم الموظف'),   // FIX-92
                            TextInput::make('number')->label('الرقم')->tel()->required()->regex('/^[0-9+\s\-]{6,20}$/'),
                            Toggle::make('visible')->label('يظهر في الموقع')->default(true)->inline(false),
                        ])
                        ->columns(3)
                        ->reorderable()
                        ->defaultItems(0)
                        ->addActionLabel('إضافة رقم'),
                ]),

            Section::make('واتساب')
                ->collapsible()
                ->schema([
                    Toggle::make('whatsapp_button_enabled')->label('زرار واتساب العائم في الموقع')->live(),
                    \Filament\Forms\Components\Radio::make('whatsapp_float_side')->label('مكان الزرار العائم')   // FIX-89
                        ->options(['start' => 'يمين الشاشة (أول السطر)', 'end' => 'شمال الشاشة — فوق زرار "اختار لعربيتك"'])
                        ->default('start')->inline()
                        ->visible(fn ($get) => (bool) $get('whatsapp_button_enabled')),
                    Repeater::make('whatsapp_numbers')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('label')->label('اسم الرقم')->placeholder('مثال: الاستفسارات')->required()->maxLength(50)->helperText('بيظهر للعميل في الموقع — مش اسم الموظف'),   // FIX-92
                            TextInput::make('number')->label('الرقم')->tel()->required()
                                ->regex('/^\d{10,15}$/')
                                ->dehydrateStateUsing(fn (?string $state) => preg_match('/^0(1\d{9})$/', (string) $state, $m) ? '20' . $m[1] : $state)
                                ->helperText('اكتبه زي ما هو (010...) — بيتحوّل لوحده للكود الدولي (2010...)'),
                            Toggle::make('visible')->label('يظهر في الموقع')->default(true)->inline(false),
                            Textarea::make('default_message')->label('الرسالة الافتراضية')->rows(2)->maxLength(300)->columnSpanFull(),
                        ])
                        ->columns(3)
                        ->reorderable()
                        ->defaultItems(0)
                        ->addActionLabel('إضافة رقم واتساب'),
                ]),

            Section::make('البريد الإلكتروني')
                ->collapsible()
                ->schema([
                    Repeater::make('emails')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('label')->label('الاسم')->placeholder('مثال: المبيعات')->required()->maxLength(50),
                            TextInput::make('email')->label('الإيميل')->email()->required()->maxLength(150),
                            Toggle::make('visible')->label('يظهر في الموقع')->default(true)->inline(false),
                        ])
                        ->columns(3)
                        ->reorderable()
                        ->defaultItems(0)
                        ->addActionLabel('إضافة إيميل'),
                ]),

            Section::make('العنوان والخريطة')
                ->collapsible()
                ->schema([
                    Textarea::make('address')->label('العنوان')->rows(2)->maxLength(300),
                    TextInput::make('map_url')->label('رابط Google Maps')->url()->maxLength(500)
                        ->helperText('اللينك اللي بيفتح الموقع على الخريطة (زرار "الاتجاهات")'),
                    TextInput::make('map_embed_url')->label('رابط الخريطة المدمجة')->url()->maxLength(1000)
                        ->startsWith(['https://www.google.com/maps/embed'])
                        ->helperText('من Google Maps ← مشاركة ← تضمين خريطة ← انسخ اللينك اللي جوه src="..." بس'),
                ]),

            Section::make('مواعيد العمل')
                ->collapsible()
                ->schema([
                    Repeater::make('working_hours')
                        ->hiddenLabel()
                        ->schema([
                            Select::make('day')->label('اليوم')->options($days)->disabled()->dehydrated(),
                            Toggle::make('open')->label('مفتوح')->inline(false)->live(),
                            TimePicker::make('from')->label('من')->seconds(false),
                            TimePicker::make('to')->label('إلى')->seconds(false),
                        ])
                        ->columns(4)
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false),
                    TextInput::make('hours_note')->label('ملاحظة على المواعيد')->placeholder('مثال: المواعيد بتتغيّر في رمضان')->maxLength(200),
                ]),
        ]);
    }
}
