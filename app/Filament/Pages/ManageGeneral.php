<?php

namespace App\Filament\Pages;

use App\Settings\GeneralSettings;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ManageGeneral extends SettingsPage
{
    use HasPageShield;

    protected static string $settings = GeneralSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'الإعدادات العامة';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'الإعدادات';
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-cog-6-tooth';
    }

    public function getTitle(): string
    {
        return 'الإعدادات العامة';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات المركز')
                ->columns(2)
                ->schema([
                    TextInput::make('site_name')
                        ->label('اسم الموقع')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('tagline')
                        ->label('الشعار المختصر')
                        ->maxLength(150),
                ]),
            Section::make('التواصل')
                ->columns(3)
                ->schema([
                    TextInput::make('phone')
                        ->label('التليفون')
                        ->tel()
                        ->maxLength(20),
                    TextInput::make('whatsapp')
                        ->label('واتساب')
                        ->tel()
                        ->helperText('بالكود الدولي من غير + (مثال: 2010xxxxxxxx)')
                        ->maxLength(20),
                    TextInput::make('email')
                        ->label('البريد الإلكتروني')
                        ->email()
                        ->maxLength(150),
                ]),
        ]);
    }
}