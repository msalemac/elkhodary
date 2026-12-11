<?php

namespace Modules\Catalog\Settings;

use Spatie\LaravelSettings\Settings;

/** الفحص: بيظهر لأي حالة مفعّل فيها "تقرير فحص" (الحالات ← تقرير فحص متاح) */
class InspectionSettings extends Settings
{
    /** مفتاح عام — مقفول ← الفحص مش بيظهر خالص */
    public bool $enabled;

    /** الأقسام اللي فيها DOT وقياس المداس (والأقسام اللي تحتها) */
    public array $tread_category_ids;

    /** عمق المداس للكاوتش الجديد (مم) — منه بتتحسب النسبة */
    public float $new_tread_mm;

    /** أقل من النسبة دي ← تحذير أحمر */
    public int $tread_warn_pct;

    /** DOT إجباري (لو القسم فيه DOT) */
    public bool $dot_required;

    /** التقييمات المتاحة */
    public array $grades;

    /** الإصلاحات الشائعة (اختيار سريع) */
    public array $repairs;

    /** بنود فحص جاهزة (الاستدارة، الوش…) — الموظف يكتب قيمتها */
    public array $check_labels;

    public static function group(): string
    {
        return 'inspection';
    }
}
