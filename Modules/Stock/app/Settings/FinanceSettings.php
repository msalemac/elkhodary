<?php

namespace Modules\Stock\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * 💰 الإعدادات ← المالية (P-1 — 01 §18 · 02 §24)
 * كل ده سري (للي عنده صلاحية الصفحة) — ولا حاجة منه بتوصل للموقع.
 */
class FinanceSettings extends Settings
{
    /** طريقة حساب التكلفة في التقارير: avg (المتوسط المرجّح) · fifo (الأقدم يطلع الأول) · last (آخر سعر شراء) */
    public string $cost_method;

    /** الضريبة شغالة في النظام كله؟ (لو لأ: خانة الضريبة بتختفي من الفواتير) */
    public bool $vat_enabled;

    /** النسبة (%) — بتتحفظ مع كل فاتورة وقتها */
    public float $vat_rate;

    /** الضريبة بتدخل في تكلفة الفردة؟ (لو بتسترجعها: لأ) */
    public bool $vat_in_cost;

    /** تنبيه لو التكلفة وصلت النسبة دي من سعر البيع (90 = التكلفة ≥ 90% من السعر) */
    public int $cost_alert_pct;

    /** مدة الحجز بالساعات (P-5) */
    public int $reservation_hours;

    /** يتباع بأكتر من الرصيد؟ (لأ = البيعة بتقف لو الكمية مش موجودة) */
    public bool $allow_negative;

    public static function group(): string
    {
        return 'finance';
    }
}
