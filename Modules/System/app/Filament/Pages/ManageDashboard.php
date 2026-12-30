<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Filament\Forms\IconPicker;
use Modules\System\Settings\DashboardSettings;
use Modules\System\Support\Nav;
use Modules\System\Support\QuickLinks;

/** FIX-136: أزرار الدخول السريع في صفحة البداية — إيه اللي يظهر وبأي ترتيب (الظهور لكل موظف حسب صلاحياته) */
class ManageDashboard extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = DashboardSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'أزرار صفحة البداية';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('squares-four');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public function getTitle(): string
    {
        return 'أزرار الدخول السريع';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('أزرار الدخول السريع (فوق في صفحة البداية)')->columnSpanFull()
                ->description('زرار كبير لكل قسم فيه إدخال بيانات — الموظف يدوس يروح لقايمة القسم على طول. كل موظف بيشوف الأزرار اللي عنده صلاحيتها بس.')
                ->schema([
                    Toggle::make('quick_enabled')->label('الأزرار شغالة')->inline(false)->withHelp('dash.quick'),
                    Repeater::make('quick_links')->label('الأزرار')->columnSpanFull()->withHelp('dash.quick_links')
                        ->schema([
                            Select::make('target')->label('القسم')->required()->searchable()->native(false)
                                ->options(fn () => QuickLinks::targets())->columnSpanFull(),
                            TextInput::make('label')->label('اسم الزرار')->maxLength(30)->placeholder('فاضي = اسم القسم')->withHelp('dash.quick_label'),
                            IconPicker::make('icon')->helperText('فاضية = أيقونة القسم'),
                            ColorPicker::make('color')->label('اللون')->helperText('فاضي = لون المجموعة'),
                            Toggle::make('visible')->label('ظاهر')->default(true)->inline(false),
                        ])->columns(['default' => 1, 'md' => 2])->reorderable()->collapsible()->collapsed()->defaultItems(0)->maxItems(16)
                        ->itemLabel(fn (array $state) => (filled($state['label'] ?? null) ? $state['label'] : (QuickLinks::targets()[$state['target'] ?? ''] ?? 'زرار')) . (($state['visible'] ?? true) ? '' : ' (مخفي)'))
                        ->addActionLabel('زرار'),
                ]),
        ]);
    }
}
