<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\AppearanceSettings;
use Modules\System\Support\Icons;

class ManageAppearance extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = AppearanceSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'المظهر';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'الإعدادات';
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-paint-brush';
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public function getTitle(): string
    {
        return 'مظهر الموقع';
    }

    public function form(Schema $schema): Schema
    {
        $hex = ['regex:/^#[0-9A-Fa-f]{6}$/'];

        return $schema->components([
            Section::make('الألوان والخط')
                ->description('بتتطبّق على الموقع فورًا من غير أي build')
                ->columns(2)
                ->schema([
                    ColorPicker::make('primary_color')->label('اللون الأساسي')->required()->rules($hex),
                    ColorPicker::make('secondary_color')->label('اللون الثانوي')->required()->rules($hex),
                    Select::make('font')->label('الخط')->options(AppearanceSettings::fonts())
                        ->required()->native(false),
                    Select::make('icon_style')->label('شكل الأيقونات في الموقع')->native(false)->required()->withHelp('system.appearance.icon_style')
                        ->options(Icons::WEIGHTS)
                        ->helperText('بيغيّر كل الأيقونات مرة واحدة (القوائم، الفوتر، التواصل، الموبايل…)'),
                    Toggle::make('panel_brand_colors')->label('نفس اللون الأساسي في لوحة التحكم')->inline(false)
                        ->helperText('الأزرار والروابط في اللوحة بتاخد اللون الأساسي (بيبان بعد الحفظ + Refresh)'),
                ]),

            Section::make('الوضع الفاتح والغامق')
                ->columns(2)
                ->schema([
                    Select::make('theme_mode')->label('الوضع الافتراضي')->options(AppearanceSettings::themeModes())
                        ->required()->native(false),
                    Toggle::make('theme_toggle')->label('زرار تبديل للزائر')->inline(false),
                ]),

            Section::make('الشريط العلوي')
                ->description('سطر فوق الهيدر — عرض، إعلان، تنبيه مواعيد…')
                ->collapsible()
                ->columns(2)
                ->schema([
                    Toggle::make('top_bar_enabled')->label('يظهر')->live()->columnSpanFull(),
                    TextInput::make('top_bar_text')->label('النص')->maxLength(200)
                        ->required(fn (Get $get) => (bool) $get('top_bar_enabled'))
                        ->visible(fn (Get $get) => (bool) $get('top_bar_enabled')),
                    TextInput::make('top_bar_link')->label('رابط (اختياري)')->url()->maxLength(500)
                        ->visible(fn (Get $get) => (bool) $get('top_bar_enabled')),
                ]),

            Section::make('الفوتر')
                ->collapsible()
                ->columns(3)
                ->schema([
                    Toggle::make('footer_show_social')->label('السوشيال ميديا')->inline(false),
                    Toggle::make('footer_show_hours')->label('مواعيد العمل')->inline(false),
                    Toggle::make('footer_show_map')->label('الخريطة')->inline(false),
                    TextInput::make('copyright_text')->label('سطر الحقوق')->maxLength(200)
                        ->placeholder('لو فاضي ← © السنة + اسم الموقع')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
