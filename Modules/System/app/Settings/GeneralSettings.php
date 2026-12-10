<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * الهوية: اسم الموقع والوصف واللوجو والأيقونة.
 * (التليفونات والواتساب والإيميل اتنقلوا لـ ContactSettings)
 */
class GeneralSettings extends Settings
{
    public string $site_name;

    public ?string $tagline;

    public ?string $description;

    /** مسار اللوجو للوضع الفاتح (على disk: public) */
    public ?string $logo_light;

    /** مسار اللوجو للوضع الغامق */
    public ?string $logo_dark;

    /** أيقونة المتصفح */
    public ?string $favicon;

    public static function group(): string
    {
        return 'general';
    }
}
