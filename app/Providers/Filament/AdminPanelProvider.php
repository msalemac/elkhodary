<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
            $panel = $panel
            ->default()
            ->id('admin')
            ->path(config('app.admin_path'))
            // ⚡ PERF-1: التنقل جوه اللوحة من غير إعادة تحميل الصفحة كلها (CSS/JS/الخطوط بتفضل)
            ->spa()
            ->spaUrlExceptions(fn (): array => [url('/_system/*'), url('/reports/print*')])
            ->login(\App\Filament\Pages\Auth\Login::class)
            // A-1: التحقق بخطوتين — الميزة بتتفتح من النظام ← الأمان (TwoFactorApp بيقفلها لو مقفولة)،
            // و"إجباري" للأدوار المختارة هناك بيتفحص في RequireTwoFactor (مش وقت تسجيل الروابط).
            ->multiFactorAuthentication(
                fn () => [\Modules\System\Support\Security\TwoFactorApp::make()->recoverable()
                    ->brandName(rescue(fn () => app(\Modules\System\Settings\GeneralSettings::class)->site_name, 'Elkhodary', false))],
                isRequired: true,
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(\Modules\System\Http\Middleware\RequireTwoFactor::class)
            ->colors(fn (): array => ['primary' => \Modules\System\Support\Brand::panelPrimary()])
            // LOOK-1: نفس اسم ولوجو الموقع (الإعدادات ← الهوية) — لو مفيش لوجو يفضل الاسم مكتوب
            ->brandName(fn () => rescue(fn () => app(\Modules\System\Settings\GeneralSettings::class)->site_name, null, false) ?: config('app.name'))
            ->brandLogo(fn () => rescue(fn () => ($l = app(\Modules\System\Settings\GeneralSettings::class)->logo_light) ? \Illuminate\Support\Facades\Storage::disk('public')->url($l) : null, null, false))
            ->darkModeBrandLogo(fn () => rescue(fn () => ($l = app(\Modules\System\Settings\GeneralSettings::class)->logo_dark) ? \Illuminate\Support\Facades\Storage::disk('public')->url($l) : null, null, false))
            ->brandLogoHeight('2.5rem')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
                \Modules\System\Http\Middleware\RedirectToSetup::class,   // W-2: موقع جديد ← المعالج
            ]);
            
        // الموديولات المفعّلة بس: Filament يلاقي شاشاتها (لو موديول اتقفل، شاشاته بتختفي)
        foreach (\Nwidart\Modules\Facades\Module::allEnabled() as $module) {
            $name = $module->getName();
            $base = $module->getPath() . '/app/Filament';

            if (is_dir($base . '/Resources')) {
                $panel->discoverResources(in: $base . '/Resources', for: "Modules\\{$name}\\Filament\\Resources");
            }
            if (is_dir($base . '/Pages')) {
                $panel->discoverPages(in: $base . '/Pages', for: "Modules\\{$name}\\Filament\\Pages");
            }
            if (is_dir($base . '/Widgets')) {
                $panel->discoverWidgets(in: $base . '/Widgets', for: "Modules\\{$name}\\Filament\\Widgets");
            }
        }

        return $panel;
    }
}
