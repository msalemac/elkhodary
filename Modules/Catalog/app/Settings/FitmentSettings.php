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

    // ── التحديث من اللوحة (FIX-44): الزرار بيسجّل طلب ← schedule:run بينفّذه في الخلفية ← النتيجة في الجرس
    /** null = مفيش طلب · 'plan' = ملخص بس · 'apply' = نفّذ */
    public ?string $import_requested;

    public ?string $import_requested_at;

    // ── اختار لعربيتك نفسها (STEP 25 — 01 §9، 02 §28 "الإعدادات ← اختار لعربيتك")
    /** الأداة شغالة للعميل (/fitment + بوكس الرئيسية) */
    public bool $finder_enabled;

    /** التابات: بالعربية · بمقاس الكاوتش · بمقاس الجنط */
    public array $tabs;

    /** نسمح بنتايج "بفلانشة تغيير أبعاد" (PCD مختلف) */
    public bool $allow_adapters;

    /** نسمح بنتايج "بفلانشة طرد" (أوفست أكبر من المدى) */
    public bool $allow_spacers;

    /** سماحية الأوفست برّه مدى العربية (مم) قبل ما نعتبره محتاج فلانشة */
    public int $offset_margin;

    /** فلانشة أتخن من كده ← "يُفضّل معاينة في المركز" */
    public int $inspect_spacer_mm;

    /** تكبير الجنط أكتر من كده (+2) ← "يُفضّل معاينة" */
    public int $inspect_upsize;

    /** صفحات الموديلات /fitment/{make}/{model}/{year} تتأرشف في جوجل */
    public bool $index_model_pages;

    // FIX-69: صندوق "اختار لعربيتك" في صفحات تانية
    /** categories | item | search | services | float — (الرئيسية و/fitment ليهم الصندوق أصلًا) */
    public array $widget_places = [];

    /** مسارات زيادة يظهر فوقها: /about · /fleet · /services/* */
    public array $widget_include = [];

    /** مسارات ممنوع يظهر فيها خالص (حتى الزرار العائم) */
    public array $widget_exclude = [];

    /** sm | md | lg — أيقونات العنوان والتابات */
    public string $widget_icon = 'md';

    /** النتيجة تفتح في تاب جديد */
    public bool $widget_new_tab = false;

    // FIX-137: قفل أدوات المقاسات بباسورد (للموظفين) — مقفولة = الأدوات وكل لينكاتها مستخبية عن العملاء
    public bool $tools_locked = false;

    /** bcrypt — الباسورد نفسه عمره ما بيتخزن */
    public ?string $tools_password = null;

    /** تفضل مفتوحة على الجهاز كام ساعة */
    public int $tools_unlock_hours = 12;

    // FIX-70: شريط أدوات المقاسات
    /** read | calculator | compare — بالترتيب، واللي مش موجودة ما بتظهرش في الشريط */
    public array $tools_tabs = ['read', 'calculator', 'compare'];

    /** fitbox | categories | item | search | services — أماكن الشريط برّه صفحات الأدوات */
    public array $tools_places = [];

    /** sm | md | lg */
    public string $tools_icon = 'md';

    public bool $tools_new_tab = false;

    public static function group(): string
    {
        return 'fitment';
    }
}
