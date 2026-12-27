<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\GeneralSettings;
use Modules\System\Support\Nav;

class ManageIdentity extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = GeneralSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'الهوية';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('appearance');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('identification-card');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public function getTitle(): string
    {
        return 'الهوية';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('الاسم والوصف')
                ->collapsible()
                ->columns(2)
                ->schema([
                    TextInput::make('site_name')->label('اسم الموقع')->required()->maxLength(100),
                    TextInput::make('tagline')->label('الشعار المختصر')->maxLength(150),
                    Textarea::make('description')->label('وصف قصير للمركز')->rows(3)->maxLength(500)
                        ->helperText('بيظهر في الفوتر، ووصف الموقع في جوجل لو مفيش وصف مخصوص')
                        ->columnSpanFull(),
                ]),

            Section::make('اللوجو والأيقونة')
                ->description('PNG أو WebP بخلفية شفافة — بيتخزن على السيرفر في storage/app/public/branding')
                ->collapsible()
                ->columns(3)
                ->schema([
                    FileUpload::make('logo_light')->label('اللوجو (الوضع الفاتح)')
                        ->image()->disk('public')->directory('branding')->visibility('public')
                        ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                        ->maxSize(2048)->slim(600, 300),
                    FileUpload::make('logo_dark')->label('اللوجو (الوضع الغامق)')
                        ->image()->disk('public')->directory('branding')->visibility('public')
                        ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                        ->maxSize(2048)->slim(600, 300)
                        ->helperText('لو فاضي، بيتستخدم لوجو الوضع الفاتح'),
                    FileUpload::make('favicon')->label('أيقونة المتصفح (favicon)')
                        ->image()->disk('public')->directory('branding')->visibility('public')
                        ->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon'])
                        ->maxSize(512)
                        ->helperText('مربعة — 512×512 PNG أفضل'),
                ]),
        ]);
    }
}
