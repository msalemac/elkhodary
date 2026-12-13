<?php

namespace Modules\Fleet\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Fleet\Settings\FleetSettings;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;

/** 🚚 الإعدادات ← الشركات والأساطيل (L-2) — تشغيل/إيقاف + نص الصفحة */
class ManageFleet extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = FleetSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'الشركات والأساطيل';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('buildings');
    }

    public static function getNavigationSort(): ?int
    {
        return 31;
    }

    public function getTitle(): string
    {
        return 'الشركات والأساطيل';
    }

    public function getSubheading(): ?string
    {
        return 'موديول مقفول: لما تشغّله تظهر صفحة /fleet وقوايم الطلبات والشركات والشغل وتقرير الأساطيل. الإيقاف بيخبّيهم والبيانات بتفضل.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Toggle::make('enabled')->label('الموديول شغال')->inline(false)->withHelp('fleet.enabled'),
                TextInput::make('title')->label('عنوان الصفحة')->maxLength(100),
                Textarea::make('intro')->label('سطر التعريف')->rows(2)->maxLength(300)->columnSpanFull(),
                TagsInput::make('points')->label('المميزات (نقط)')->reorderable()->columnSpanFull(),
            ]),
        ]);
    }
}
