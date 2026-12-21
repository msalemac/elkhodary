<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Auth;

/**
 * وضع التدريب: الموظف يتمرّن على الإدخال من غير ما يأثر على البيانات الحقيقية.
 *  - الشغّال/القافل: لكل مستخدم في جلسته (زرار فوق في اللوحة).
 *  - أي حاجة بتتعمل وهو شغّال ← is_training = true.
 *  - بره وضع التدريب: بيانات التدريب **مخفية** من اللوحة والموقع (Global Scope).
 *  - الترمينال والطابور (cron) بيشوفوا الكل (عشان الصور والمهام تكمّل).
 */
final class Training
{
    public const SESSION_KEY = 'training_mode';

    /** للاختبارات بس (الترمينال دايمًا برّه التدريب) */
    public static ?bool $force = null;

    public static function active(): bool
    {
        if (self::$force !== null) {
            return self::$force;
        }
        if (app()->runningInConsole() || ! app()->bound('session')) {
            return false;
        }

        return Auth::check() && (bool) session(self::SESSION_KEY, false);
    }

    /** الـ Scope يتطبّق؟ (لأ في الترمينال/الطابور) */
    public static function shouldHide(): bool
    {
        return (self::$force !== null || ! app()->runningInConsole()) && ! self::active();
    }

    public static function toggle(): bool
    {
        $on = ! self::active();
        session([self::SESSION_KEY => $on]);

        return $on;
    }
}
