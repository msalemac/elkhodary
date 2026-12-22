<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/** A-1: الأمان — التحقق بخطوتين. الشاشة: النظام ← الأمان (ManageSecurity) */
class SecuritySettings extends Settings
{
    /** الميزة شغالة: كل مستخدم يقدر يفعّلها من "حسابي" */
    public bool $mfa_enabled = false;

    /** أدوار لازم تفعّلها (أول دخول بيروح على صفحة التفعيل ومش بيكمل من غيرها) */
    public array $mfa_required_roles = [];

    /** FIX-78: البيانات التجريبية مسموحة على الموقع الأساسي (المطوّر بيشغّلها ويقفلها من صفحة البيانات التجريبية) */
    public bool $demo_enabled = false;

    public static function group(): string
    {
        return 'security';
    }

    /** من الجدول مباشرة (بيتنادي من مزوّد اللوحة قبل أي حاجة) */
    public static function read(): array
    {
        $get = fn (string $n, mixed $d) => rescue(fn () => json_decode((string) \Illuminate\Support\Facades\DB::table('settings')
            ->where('group', 'security')->where('name', $n)->value('payload'), true) ?? $d, $d, false);

        return ['enabled' => (bool) $get('mfa_enabled', false), 'roles' => (array) $get('mfa_required_roles', [])];
    }
}
