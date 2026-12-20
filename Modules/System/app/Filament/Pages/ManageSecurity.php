<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\SecuritySettings;
use Modules\System\Support\Nav;
use Modules\System\Support\Roles;
use Spatie\Permission\Models\Role;

/** A-1: النظام ← الأمان (التحقق بخطوتين) */
class ManageSecurity extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = SecuritySettings::class;

    public static function getNavigationLabel(): string
    {
        return 'الأمان (2FA)';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('shield-check');
    }

    public static function getNavigationSort(): ?int
    {
        return 8;
    }

    public function getTitle(): string
    {
        return 'الأمان — التحقق بخطوتين';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('التحقق بخطوتين (2FA)')->columns(['default' => 1, 'md' => 2])->schema([
                Toggle::make('mfa_enabled')->label('الميزة شغالة')->inline(false)->live()->withHelp('system.security.mfa')
                    ->helperText('شغالة = كل واحد يقدر يفعّلها من "حسابي". مقفولة = محدش بيتسأل على كود حتى اللي مفعّلها.'),
                CheckboxList::make('mfa_required_roles')->label('إجباري على الأدوار دي')->withHelp('system.security.mfa_roles')->visible(fn (Get $get) => $get('mfa_enabled'))
                    ->options(fn () => Role::query()->pluck('name', 'name')->mapWithKeys(fn ($n) => [$n => Roles::label($n)])->all())
                    ->helperText('اللي دوره متعلّم ومش مفعّلها: أول ما يدخل بيروح على صفحة التفعيل ومش بيكمل من غيرها.'),
                Placeholder::make('how')->label('إزاي؟')->columnSpanFull()->content('1) شغّل الميزة واحفظ. 2) من "حسابي" ← التحقق بخطوتين ← فعّل: امسح الـ QR بتطبيق Google Authenticator أو Microsoft Authenticator واكتب الكود. 3) احفظ الأكواد الاحتياطية في مكان آمن. الموبايل ضاع؟ المطوّر: المستخدمين ← "إلغاء 2FA"، أو من الترمينال: site:admin.'),
            ]),
        ]);
    }
}
