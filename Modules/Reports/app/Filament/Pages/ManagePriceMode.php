<?php

namespace Modules\Reports\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\URL;
use Modules\Reports\Settings\PriceModeSettings;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;

/** 🔒 الإعدادات ← وضع الأسعار (R-4 — 01 §16) */
class ManagePriceMode extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = PriceModeSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'وضع الأسعار';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('lock-key');
    }

    public static function getNavigationSort(): ?int
    {
        return 8;
    }

    public function getTitle(): string
    {
        return 'وضع الأسعار في المعرض';
    }

    public function getSubheading(): ?string
    {
        return 'الموظف في المعرض يشوف سعر البيع والمتاح على الموقع نفسه برمز — التكلفة والربح وأقل سعر عمرهم ما بيظهروا.';
    }

    public function mount(): void
    {
        parent::mount();
        if ($name = session('pm_registered')) {
            Notification::make()->success()->title('اتسجّل الجهاز ده: ' . $name)->send();
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('التشغيل')->columns(['default' => 1, 'md' => 2])->columnSpanFull()->schema([
                Toggle::make('enabled')->label('وضع الأسعار شغال')->inline(false)->withHelp('pm.enabled'),
                Toggle::make('show_footer_icon')->label('🔒 في الفوتر')->inline(false)->withHelp('pm.footer_icon'),
                Toggle::make('show_lock_button')->label('🔒 جنب عنوان الأقسام والصنف')->inline(false)->withHelp('pm.lock_button'),   // F-84
                TextInput::make('minutes')->label('خروج تلقائي بعد')->numeric()->minValue(1)->maxValue(60)->suffix('دقيقة')->required()->withHelp('pm.minutes'),
            ]),
            Section::make('الحماية')->columns(['default' => 1, 'md' => 2])->columnSpanFull()->schema([
                TextInput::make('max_attempts')->label('محاولات غلط قبل القفل')->numeric()->minValue(3)->maxValue(10)->required()->withHelp('pm.attempts'),
                TextInput::make('lock_minutes')->label('مدة القفل')->numeric()->minValue(5)->maxValue(240)->suffix('دقيقة')->required(),
                Toggle::make('restrict_devices')->label('أجهزة المعرض / شبكة المركز بس')->inline(false)->live()->withHelp('pm.devices'),
                TagsInput::make('allowed_ips')->label('IPs شبكة المركز')->placeholder('مثلاً 156.200.10.5')->withHelp('pm.ips')
                    ->visible(fn (Get $get) => (bool) $get('restrict_devices'))
                    ->helperText('الـ IP بتاعك دلوقتي: ' . request()->ip()),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pins')->label('رموز الموظفين')->icon('heroicon-o-key')->color('gray')
                ->url(fn () => \Modules\Reports\Filament\Resources\PriceModePins\PriceModePinResource::getUrl()),
            Action::make('device')->label('سجّل الجهاز ده')->icon('heroicon-o-device-tablet')->color('success')
                ->schema([TextInput::make('name')->label('اسم الجهاز')->default('تابلت المعرض')->required()->maxLength(70)])
                ->modalDescription('افتح الصفحة دي على تابلت/موبايل المعرض نفسه ودوس هنا — الجهاز بيتعرّف بكوكي مشفّرة لمدة سنتين.')
                ->action(fn (array $data) => redirect()->to(URL::temporarySignedRoute('price-mode.register', now()->addMinutes(5), ['name' => $data['name']]))),
            Action::make('devices')->label('الأجهزة')->icon('heroicon-o-device-phone-mobile')->color('gray')
                ->url(fn () => \Modules\Reports\Filament\Resources\PriceModeDevices\PriceModeDeviceResource::getUrl()),
            Action::make('try')->label('جرّب')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->url(url('price-mode'), true),
        ];
    }
}
