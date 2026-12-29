<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * 🛍️ الموقع والتطبيق (STEP 21b — مطابقة الملف 01):
 * ملحوظة الشرح تحت الهيدر · شريط الموبايل · لينك تقييم جوجل · الطقم المباع · ميعاد "اطلب مكالمة" · التطبيق (PWA).
 * الشاشة: المظهر ← الموقع والتطبيق (ManageStore).
 */
class StoreSettings extends Settings
{
    /** ملحوظة "أي حاجة مش واضحة؟ اضغط ⓘ" تحت الهيدر (01 §13، §22) */
    public bool $help_bar_enabled;

    /** PV-1: السعر يظهر للعميل (المستوى العام — القسم والماركة والصنف ممكن يغيّروه) */
    public bool $show_prices = false;

    /** PV-1: "محدّث بتاريخ…" جنب السعر */
    public bool $price_date = false;

    /** PV-1: كود التاجر يظهر في صفحة الصنف (الصنف ممكن يغيّره) */
    public bool $show_supplier_code = false;

    /** F-84: أقصى خصم عام (٪) — القسم والصنف ممكن يغيّروه */
    public float $max_discount = 0;

    public ?string $help_bar_text;

    /** شريط التنقّل تحت على الموبايل (01 §25.1) — العناصر من المظهر ← القوائم ← "شريط الموبايل" */
    public bool $mobile_nav_enabled;

    /** FIX-119: قايمة الهيدر (الرئيسية · الجنوط · الكاوتش…) تفضل ظاهرة على الموبايل في كل الصفحات */
    public bool $header_tabs_mobile = true;

    /** ⭐ قيّمنا على جوجل (01 §1) */
    public ?string $review_url;

    /** الطقم المباع: show = يفضل برابطه وعليه "اتباع" + "عايز زيه؟" · hide = 404 (01 §13) */
    public string $sold_mode;

    /** "اطلب مكالمة" فيها خانة الميعاد المناسب (01 §15) */
    public bool $callback_time_enabled;

    /** التطبيق (PWA — 01 §25.4) */
    public bool $pwa_enabled;

    public ?string $pwa_name;

    public ?string $pwa_short_name;

    public string $pwa_theme_color;

    public string $pwa_background_color;

    /** أيقونة مربعة PNG 512×512 على الأقل — منها بيتعمل 192 لوحده */
    public ?string $pwa_icon;

    /** رسالة "سطّب التطبيق" بعد تاني زيارة (ومش بتتكرر لو رفض) */
    public bool $pwa_install_prompt;

    /** FIX-107: عدد كروت الأصناف في الصف (الرئيسية · الأقسام · المعرض) */
    public int $grid_mobile = 2;

    public int $grid_tablet = 3;

    public int $grid_desktop = 4;

    /** FIX-115: شريط أيقونات الأقسام — الصفحات اللي يظهر فيها (فاضي = مقفول) والأقسام (فاضي = كلها) */
    public array $cat_bar_places = [];

    public array $cat_bar_categories = [];

    /** FIX-117: مربعات إضافية في الشريط (الخدمات · شغلنا · أي رابط): icon · title · url · color · visible */
    public array $cat_bar_extra = [];

    /** FIX-106: المعرض (/shop) — أيقونات الأقسام فوق وأي أقسام تظهر فيها (فاضي = كل الأقسام الظاهرة) */
    public bool $shop_tiles = true;

    /** @var array<int, int> */
    public array $shop_categories = [];

    public static function group(): string
    {
        return 'store';
    }
}
