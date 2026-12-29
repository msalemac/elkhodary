<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\AppearanceSettings;
use Modules\System\Support\Icons;
use Modules\System\Support\Nav;
use Modules\System\Support\PanelTheme;

/**
 * المظهر — 3 تابات: الموقع · اللوحة · ألوان المجموعات.
 * كل تغيير بيتطبّق من غير build، والمعاينة بتتحدّث وانت بتختار.
 */
class ManageAppearance extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges {
        afterSave as logSettingsAfterSave;
    }

    protected static string $settings = AppearanceSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'المظهر';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('appearance');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('palette');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public function getTitle(): string
    {
        return 'المظهر';
    }

    protected function getHeaderActions(): array
    {
        return [
            // CLOSE-1: هوية الخضري (01 §5): أحمر + كحلي + أبيض — بضغطة
            Action::make('brandColors')->label('🎨 ألوان الخضري')->color('gray')
                ->requiresConfirmation()
                ->modalHeading('ألوان الخضري: أحمر + كحلي')
                ->modalDescription('اللون الأساسي ← أحمر الخضري (#C8102E) · الثانوي ← كحلي (#1B2A4A — الهيدر والفوتر والهيرو) · وألوان اللوحة تمشي على الأساسي. باقي الإعدادات ما بتتلمسش.')
                ->action(function (): void {
                    $s = app(AppearanceSettings::class);
                    $s->primary_color = \Modules\System\Support\Brand::DEFAULT_PRIMARY;
                    $s->secondary_color = \Modules\System\Support\Brand::DEFAULT_SECONDARY;
                    $s->panel_brand_colors = true;
                    $s->save();
                    Notification::make()->success()->title('اتطبّقت ألوان الخضري ✓')->body('افتح الموقع واعمل Ctrl+F5')->send();
                    $this->redirect(static::getUrl());
                }),
            Action::make('resetTheme')->label('رجوع للافتراضي')->icon('heroicon-o-arrow-uturn-left')->color('gray')
                ->requiresConfirmation()
                ->modalDescription('شكل اللوحة وحجم الخط والحواف والظلال وألوان المجموعات هيرجعوا للأصل. ألوان الموقع والخط والشريط العلوي والفوتر مش هيتغيّروا.')
                ->action(function (): void {
                    $s = app(AppearanceSettings::class);
                    foreach (PanelTheme::DEFAULTS as $key => $value) {
                        $s->{$key} = $value;
                    }
                    $s->panel_group_colors = [];
                    $s->site_font_size = 'md';
                    $s->site_radius = 'medium';
                    $s->site_shadow = 'soft';
                    $s->save();

                    Notification::make()->success()->title('رجع للشكل الافتراضي')->send();
                    $this->redirect(static::getUrl());
                }),
        ];
    }

    /** بعد الحفظ: السجل + إعادة تحميل الصفحة عشان شكل اللوحة الجديد يبان فورًا */
    protected function afterSave(): void
    {
        $this->logSettingsAfterSave();
        $this->redirect(static::getUrl());
    }

    public function form(Schema $schema): Schema
    {
        $hex = ['regex:/^#[0-9A-Fa-f]{6}$/'];
        $pills = fn (ToggleButtons $f) => $f->inline()->grouped()->required()->live();

        return $schema->components([
            Tabs::make('appearance')->persistTabInQueryString()->columnSpanFull()->tabs([

                Tab::make('الموقع')->icon('heroicon-o-globe-alt')->schema([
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
                        ]),

                    Section::make('الحجم والحواف والظلال')->columns(3)->schema([
                        $pills(ToggleButtons::make('site_font_size')->label('حجم الخط')->options(PanelTheme::SIZES))->withHelp('system.appearance.font_size'),
                        $pills(ToggleButtons::make('site_radius')->label('استدارة الحواف')->options(PanelTheme::RADII)),
                        $pills(ToggleButtons::make('site_shadow')->label('الظلال')->options(PanelTheme::SHADOWS)),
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
                            Toggle::make('footer_show_social')->label('السوشيال ميديا')->inline(false)->withHelp('look.footer'),
                            Toggle::make('footer_show_hours')->label('مواعيد العمل')->inline(false),
                            Toggle::make('footer_show_map')->label('الخريطة (خريطة صغيرة + زرار)')->inline(false),   // FIX-120
                            Toggle::make('footer_show_payments')->label('طرق الدفع')->inline(false),
                            Toggle::make('footer_show_review')->label('زرار "قيّمنا على جوجل"')->inline(false),
                            TextInput::make('copyright_text')->label('سطر الحقوق')->maxLength(200)
                                ->placeholder('لو فاضي ← © السنة + اسم الموقع')
                                ->columnSpanFull(),
                        ]),
                ]),

                Tab::make('اللوحة')->icon('heroicon-o-squares-2x2')->schema([
                    Grid::make(['default' => 1, 'lg' => 2])->schema([
                        Section::make('شكل اللوحة')->description('بيتطبّق على كل الشاشات — الحالية واللي هتتعمل بعدين')->schema([
                            Select::make('panel_font')->label('الخط')->options(AppearanceSettings::fonts())->required()->native(false)->live(),
                            $pills(ToggleButtons::make('panel_font_size')->label('حجم الخط')->options(PanelTheme::SIZES))->withHelp('system.appearance.font_size'),
                            $pills(ToggleButtons::make('panel_radius')->label('استدارة الحواف')->options(PanelTheme::RADII)),
                            $pills(ToggleButtons::make('panel_shadow')->label('الظلال')->options(PanelTheme::SHADOWS)),
                            Select::make('panel_icon_style')->label('شكل أيقونات القائمة')->options(PanelTheme::ICON_STYLES)
                                ->required()->native(false)->live()->withHelp('system.appearance.panel_icon_style'),
                            Select::make('panel_icon_weight')->label('ستايل الأيقونة نفسها')->options(Icons::WEIGHTS)->required()->native(false)->live(),
                            Toggle::make('panel_sidebar_collapsible')->label('زرار تصغير القائمة لأيقونات بس (كمبيوتر)')->inline(false),
                            Toggle::make('panel_brand_colors')->label('اللون الأساسي للموقع في الأزرار والروابط')->inline(false),
                        ]),
                        Section::make('معاينة')->description('شكل تقريبي — الشكل الكامل بيبان بعد الحفظ')->schema([
                            TextEntry::make('panel_preview')->hiddenLabel()
                                ->state(fn (Get $get) => new HtmlString(view('system::appearance.panel-preview', [
                                    'groups' => Nav::groups(),
                                    'colors' => (array) ($get('panel_group_colors') ?? []),
                                    'style' => (string) $get('panel_icon_style'),
                                    'weight' => (string) $get('panel_icon_weight'),
                                    'radius' => (string) $get('panel_radius'),
                                    'shadow' => (string) $get('panel_shadow'),
                                    'size' => (string) $get('panel_font_size'),
                                    'font' => AppearanceSettings::fonts()[(string) $get('panel_font')] ?? 'Cairo',
                                ])->render())),
                        ]),
                    ]),
                ]),

                Tab::make('ألوان المجموعات')->icon('heroicon-o-swatch')->schema([
                    Section::make()->description('كل مجموعة في القائمة ليها لون — الموظف بيعرف القسم من لونه. فاضي ← اللون الافتراضي.')
                        ->columns(['default' => 1, 'md' => 2, 'xl' => 3])
                        ->schema(collect(Nav::groups())->map(
                            fn (array $g, string $key) => ColorPicker::make("panel_group_colors.{$key}")->label($g['label'])
                                ->placeholder(Nav::defaults()[$key] ?? '')->rules(['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'])->live()
                        )->values()->all()),
                ]),
            ]),
        ]);
    }
}
