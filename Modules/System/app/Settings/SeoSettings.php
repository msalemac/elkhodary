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

    // ── SEO-1
    /** [type => ['title' => '…{vars}…', 'description' => '…']] — item · category · service · page */
    public array $templates = [];

    /** Schema "Product" لكل صنف (الاسم والكود والصور والماركة + السعر لو ظاهر) */
    public bool $product_schema = true;

    /** JSON-LD إضافي: [['label', 'where' => all|home|path, 'path', 'json']] */
    public array $extra_schema = [];

    public bool $log_404 = true;

    public const TEMPLATE_TYPES = [
        'item' => ['صفحة الصنف', '{title} {code} {brand} {category} {summary} {site}'],
        'category' => ['صفحة القسم', '{name} {parent} {description} {count} {site}'],
        'service' => ['صفحة الخدمة', '{name} {category} {summary} {site}'],
        'page' => ['الصفحات الثابتة', '{title} {site}'],
    ];

    /** القالب بعد التعويض — فاضي لو القالب فاضي. الفواصل اللي بقت يتيمة بتتشال (— | ·) */
    public function fromTemplate(string $type, string $field, array $vars): string
    {
        $tpl = (string) ($this->templates[$type][$field] ?? '');
        if (trim($tpl) === '') {
            return '';
        }
        $vars['site'] ??= rescue(fn () => app(GeneralSettings::class)->site_name, config('app.name'), false);
        $out = strtr($tpl, collect($vars)->mapWithKeys(fn ($v, $k) => ['{' . $k . '}' => trim(strip_tags((string) $v))])->all());
        $out = preg_replace('/\{[a-z_]+\}/', '', $out);
        $out = (string) preg_replace('/\s*[—|·]\s*(?=[—|·]|\s*$)/u', ' ', trim((string) preg_replace('/\s+/u', ' ', $out)));   // فاصل قبله/بعده فاضي

        return trim((string) preg_replace(['/^\s*[—|·]\s*/u', '/\s+/u'], ['', ' '], $out));
    }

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
