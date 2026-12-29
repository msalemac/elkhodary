<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\BackupSettings;
use Modules\System\Support\DriveBackup;
use Modules\System\Support\Nav;

/** FIX-123: النسخ الاحتياطي برّه السيرفر (Google Drive) */
class ManageBackup extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = BackupSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'النسخ الاحتياطي';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('cloud-arrow-up');
    }

    public static function getNavigationSort(): ?int
    {
        return 80;
    }

    public function getTitle(): string
    {
        return 'النسخ الاحتياطي على Google Drive';
    }

    public function mount(): void
    {
        parent::mount();
        if ($m = session('gd')) {
            Notification::make()->title($m)->{str_starts_with($m, '✔') ? 'success' : 'warning'}()->persistent()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        $linked = fn () => filled(app(BackupSettings::class)->google_refresh_token);

        return [
            Action::make('gd_connect')->label(fn () => $linked() ? 'اربط حساب تاني' : 'اربط Google Drive')->icon('heroicon-o-link')
                ->color(fn () => $linked() ? 'gray' : 'primary')
                ->visible(fn () => filled(app(BackupSettings::class)->google_client_id))
                ->url(fn () => route('system.gdrive.connect')),
            Action::make('gd_run')->label('ارفع آخر نسخة دلوقتي')->icon('heroicon-o-cloud-arrow-up')->visible($linked)
                ->action(function () {
                    $m = DriveBackup::run();
                    Notification::make()->title($m)->{str_starts_with($m, '✔') ? 'success' : 'danger'}()->persistent()->send();
                }),
            Action::make('health_rekey')->label('مفتاح مراقبة جديد')->icon('heroicon-o-key')->color('gray')->requiresConfirmation()   // FIX-124
                ->modalDescription('الرابط القديم هيبطّل — لازم تحدّثه في UptimeRobot.')
                ->action(function () {
                    $s = app(BackupSettings::class);
                    $s->health_key = \Illuminate\Support\Str::random(32);
                    $s->save();
                    Notification::make()->title('✔ اتعمل مفتاح جديد — انسخ الرابط الجديد لـ UptimeRobot')->success()->send();
                }),
            Action::make('gd_off')->label('فك الربط')->icon('heroicon-o-x-mark')->color('danger')->visible($linked)->requiresConfirmation()
                ->modalDescription('النسخ اللي على Drive هتفضل زي ما هي — بس الموقع مش هيرفع تاني لحد ما تربط.')
                ->action(function () {
                    DriveBackup::disconnect();
                    Notification::make()->title('✔ اتفك الربط — النسخ اللي على Drive زي ما هي')->success()->send();
                    $this->fillForm();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $local = fn () => collect(DriveBackup::latestLocal(true))->map(fn ($f) => basename($f) . ' (' . round(filesize($f) / 1048576, 1) . 'MB · ' . date('Y-m-d H:i', filemtime($f)) . ')')->implode(' — ') ?: 'مفيش نسخ على السيرفر لسه';

        return $schema->components([
            Section::make('الحالة')->columns(2)
                ->schema([
                    Placeholder::make('gd_account')->label('الحساب المربوط')
                        ->content(fn () => app(BackupSettings::class)->google_account ?: (filled(app(BackupSettings::class)->google_refresh_token) ? 'مربوط' : 'مش مربوط')),
                    Placeholder::make('gd_last')->label('آخر رفع')
                        ->content(fn () => ($s = app(BackupSettings::class))->last_at ? $s->last_at . ' · ' . $s->last_status : 'لسه'),
                    Placeholder::make('gd_local')->label('آخر نسخة على السيرفر')->columnSpanFull()->content($local),
                ]),
            Section::make('الإعدادات')->columns(2)
                ->schema([
                    Toggle::make('drive_enabled')->label('ارفع لوحده كل يوم 4:00 الصبح')->inline(false)->withHelp('backup.drive'),
                    Toggle::make('drive_files')->label('ارفع نسخة الصور والملفات كمان')->inline(false)->withHelp('backup.files')
                        ->helperText('بتتعمل يوم الجمعة — حجمها أكبر من القاعدة'),
                    TextInput::make('drive_folder_name')->label('اسم الفولدر في Drive')->required()->maxLength(80)->withHelp('backup.folder'),
                    TextInput::make('drive_keep')->label('كام نسخة تفضل على Drive')->numeric()->minValue(1)->maxValue(60)->required()->withHelp('backup.keep')
                        ->helperText('من كل نوع. الأقدم بيتمسح لوحده'),
                ]),
            // FIX-124: رابط المراقبة
            Section::make('مراقبة الموقع (UptimeRobot)')->collapsible()
                ->description('حط الرابط ده في uptimerobot.com (مجاني) كـ HTTP(s) monitor كل 5 دقايق — بيبعتلك لو الموقع أو القاعدة أو الـ cron أو النسخة وقعوا.')
                ->schema([
                    // FIX-127: Placeholder مالوش withHelp ← خانة للقراية بس (بتتنسخ بسهولة ومش بتتحفظ)
                    TextInput::make('health_url_view')->label('رابط المراقبة (سري)')->withHelp('backup.monitor')->readOnly()->dehydrated(false)
                        ->extraInputAttributes(['dir' => 'ltr'])->afterStateHydrated(fn (TextInput $c) => $c->state(\Modules\System\Support\Maintenance::healthUrl())),
                    Placeholder::make('health_now')->label('الحالة دلوقتي')
                        ->content(fn () => collect(\Modules\System\Support\Maintenance::health())->map(fn ($ok, $k) => ($ok ? '✔ ' : '✘ ') . ['database' => 'القاعدة', 'cron' => 'الـ cron', 'backup' => 'النسخة على السيرفر', 'disk' => 'المساحة', 'drive' => 'Google Drive'][$k])->implode(' · ')),
                ]),
            Section::make('ربط Google (مرة واحدة)')->columns(2)->collapsible()->collapsed(fn () => filled(app(BackupSettings::class)->google_refresh_token))
                ->description(new HtmlString('من <b>console.cloud.google.com</b>: اعمل مشروع ← فعّل <b>Google Drive API</b> ← OAuth consent (External) ← Credentials ← OAuth client ID نوعه <b>Web application</b> ← في Authorized redirect URIs حط الرابط اللي تحت ← انسخ Client ID وSecret هنا واحفظ ← دوس "اربط Google Drive".'))
                ->schema([
                    Placeholder::make('gd_redirect')->label('Authorized redirect URI')->columnSpanFull()
                        ->content(fn () => new HtmlString('<code dir="ltr">' . e(DriveBackup::redirectUri()) . '</code>')),
                    TextInput::make('google_client_id')->label('Client ID')->maxLength(200)->withHelp('backup.google')->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('google_client_secret')->label('Client secret')->password()->revealable()->maxLength(200)->extraInputAttributes(['dir' => 'ltr']),
                ]),
        ]);
    }
}
