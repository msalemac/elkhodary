<?php

namespace Modules\TradeIn\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;
use Modules\TradeIn\Settings\TradeInSettings;

/** ♻️ الإعدادات ← بيع طقمك القديم (L-1) — تشغيل/إيقاف الموديول */
class ManageTradeIn extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = TradeInSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'بيع طقمك القديم';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('recycle');
    }

    public static function getNavigationSort(): ?int
    {
        return 30;
    }

    public function getTitle(): string
    {
        return 'بيع طقمك القديم';
    }

    public function getSubheading(): ?string
    {
        return 'موديول مقفول: لما تشغّله تظهر صفحة /sell-your-set وقايمة الطلبات. الإيقاف بيخبّيهم والطلبات بتفضل.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Toggle::make('enabled')->label('الموديول شغال')->inline(false)->withHelp('tradein.enabled'),
                TextInput::make('max_photos')->label('أقصى عدد صور')->numeric()->minValue(1)->maxValue(10)->required(),
                Textarea::make('intro')->label('سطر فوق الفورم')->rows(2)->maxLength(300)->columnSpanFull(),
            ]),
        ]);
    }
}
