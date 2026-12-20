<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\SocialSettings;
use Modules\System\Support\Nav;

class ManageSocial extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = SocialSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'السوشيال ميديا';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('content');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('share-network');
    }

    public static function getNavigationSort(): ?int
    {
        return 4;
    }

    public function getTitle(): string
    {
        return 'السوشيال ميديا';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('حسابات السوشيال ميديا')
                ->description('أي منصة وأي عدد — بتظهر في الهيدر والفوتر بنفس الترتيب هنا (اسحب للترتيب)')
                ->schema([
                    Repeater::make('links')
                        ->hiddenLabel()
                        ->schema([
                            Select::make('platform')->label('المنصة')
                                ->options(SocialSettings::platforms())
                                ->required()
                                ->native(false),
                            TextInput::make('label')->label('الاسم الظاهر (اختياري)')
                                ->placeholder('لو فاضي بيظهر اسم المنصة')
                                ->maxLength(50),
                            TextInput::make('url')->label('الرابط')   // W-2: "#" مسموح (نسخة العرض بتحطه لحد ما الرابط الحقيقي ييجي)
                                ->required()->maxLength(500)->regex('~^(#|https?://\S+)$~')
                                ->validationMessages(['regex' => 'اكتب الرابط كامل (https://…) أو # لو لسه مفيش'])
                                ->placeholder('https://...'),
                            Toggle::make('visible')->label('يظهر في الموقع')->default(true)->inline(false),
                        ])
                        ->columns(4)
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => SocialSettings::platforms()[$state['platform'] ?? ''] ?? null)
                        ->defaultItems(0)
                        ->addActionLabel('إضافة حساب'),
                ]),
        ]);
    }
}
