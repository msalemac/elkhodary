<?php

namespace Modules\Catalog\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * 🛞 اختار لعربيتك وأدوات المقاسات (01 §9، §10 · 02 §28 "الإعدادات ← اختار لعربيتك").
 * STEP 22: الأدوات والحدود · STEP 23: بيانات العربيات والاستيراد.
 */
class FitmentSettings extends Settings
{
    /** أدوات المقاسات التلاتة شغالة في الموقع */
    public bool $tools_enabled;

    /** فرق القطر: ممتاز لحد (٪) */
    public float $tolerance_excellent;

    /** فرق القطر: مقبول لحد (٪) — أكتر من كده مش بيظهر كبديل */
    public float $tolerance_max;

    /** جنب كل مقاس "متاح عندنا" أو "بلّغني" */
    public bool $show_stock;

    /** عرض البدائل: ±مم من عرض الكاوتش الحالي */
    public int $width_range;

    // ── بيانات العربيات (STEP 23 — 01 §9.8)
    /** مصدر البيانات: ankusi (مجاني) — wheel_size (مدفوع) مستقبلًا */
    public string $data_source;

    /** سطر "مصدر البيانات" في صفحة الأداة (شرط ترخيص CC BY 4.0) */
    public bool $show_credit;

    public ?string $last_import_at;

    public ?string $last_import_version;

    public ?array $last_import_summary;

    // ── الفحص الأسبوعي (STEP 24)
    public bool $update_available;

    public ?string $remote_checked_at;

    public static function group(): string
    {
        return 'fitment';
    }
}
