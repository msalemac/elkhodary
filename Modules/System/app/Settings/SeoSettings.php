<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * السيو الافتراضي + أدوات التتبع.
 * أي صفحة في الموقع ليها عنوان/وصف خاص بيتقدّم على القيم دي.
 * ⚠ نسخة التطوير (dev.) دايمًا noindex مهما كان الإعداد هنا.
 * ⚠ مفيش خانة "كود حر" في الـ head عن قصد (أمان) — معرّفات بس.
 */
class SeoSettings extends Settings
{
    /** شكل عنوان الصفحات: {page} و{site} */
    public string $title_format;

    /** عنوان الصفحة الرئيسية (لو فاضي ← اسم الموقع — الشعار) */
    public ?string $home_title;

    /** الوصف الافتراضي (لو فاضي ← وصف المركز من الهوية) */
    public ?string $default_description;

    /** صورة المشاركة الافتراضية 1200×630 */
    public ?string $og_image;

    /** السماح لمحركات البحث بأرشفة الموقع (الإنتاج بس) */
    public bool $indexing_enabled;

    public ?string $ga4_id;

    public ?string $gtm_id;

    public ?string $facebook_pixel_id;

    public ?string $google_verification;

    public ?string $bing_verification;

    /** بيانات المحل لجوجل (JSON-LD LocalBusiness) — STEP 20 */
    public bool $schema_enabled;

    /** TireShop | AutoRepair | AutoPartsStore */
    public string $business_type;

    public ?string $geo_lat;

    public ?string $geo_lng;

    /** صفحات القسم بالفلاتر ← noindex (عشان جوجل ما يشوفش مئات النسخ من نفس الصفحة) */
    public bool $noindex_filtered;

    public const BUSINESS_TYPES = ['TireShop' => 'محل كاوتش (TireShop)', 'AutoRepair' => 'مركز صيانة (AutoRepair)', 'AutoPartsStore' => 'قطع غيار (AutoPartsStore)'];

    public function title(?string $page = null, ?string $site = null): string
    {
        $site ??= rescue(fn () => app(GeneralSettings::class)->site_name, config('app.name'), false);
        if (! $page) {
            return $this->home_title ?: $site;
        }

        return strtr($this->title_format ?: '{page} | {site}', ['{page}' => $page, '{site}' => $site]);
    }

    public static function group(): string
    {
        return 'seo';
    }
}
