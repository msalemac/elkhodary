<?php

namespace Modules\Stock\Support;

/**
 * 🧮 حساب فاتورة الشراء (P-2 — 01 §18.2) — دوال صافية من غير قاعدة بيانات (عشان stock:selftest)
 * الإجمالي ← الخصم ← بعد الخصم ← الضريبة (لو متعلّمة) ← المطلوب
 * تكلفة الفردة = سعرها × (1 − نسبة الخصم) [× (1 + الضريبة) لو بتدخل في التكلفة] ÷ معامل الوحدة
 */
final class InvoiceMath
{
    /**
     * @param  array{discount_type?:string, discount_value?:float|string|null, vat_applied?:bool, vat_rate?:float|string|null, vat_in_cost?:bool}  $head
     * @param  list<array{qty:float|string|null, unit_price:float|string|null, factor?:float|string|null}>  $lines
     * @return array{subtotal:float, discount_pct:float, discount_amount:float, after_discount:float, vat_amount:float, total:float, lines:list<array{line_total:float, base_qty:float, net_unit_cost:float}>}
     */
    public static function compute(array $head, array $lines): array
    {
        $rows = [];
        $subtotal = 0.0;
        foreach ($lines as $l) {
            $qty = max(0, (float) ($l['qty'] ?? 0));
            $price = max(0, (float) ($l['unit_price'] ?? 0));
            $factor = max(0.001, (float) ($l['factor'] ?? 1) ?: 1);
            $lt = round($qty * $price, 2);
            $subtotal += $lt;
            $rows[] = ['qty' => $qty, 'price' => $price, 'factor' => $factor, 'line_total' => $lt];
        }
        $subtotal = round($subtotal, 2);

        $val = max(0, (float) ($head['discount_value'] ?? 0));
        $pct = ($head['discount_type'] ?? 'pct') === 'amount'
            ? ($subtotal > 0 ? min(100, $val * 100 / $subtotal) : 0)
            : min(100, $val);
        $discount = round($subtotal * $pct / 100, 2);
        $after = round($subtotal - $discount, 2);
        $vatOn = (bool) ($head['vat_applied'] ?? false);
        $rate = $vatOn ? max(0, (float) ($head['vat_rate'] ?? 0)) : 0;
        $vat = round($after * $rate / 100, 2);
        $inCost = $vatOn && (bool) ($head['vat_in_cost'] ?? false);

        $out = [];
        foreach ($rows as $r) {
            $unitNet = $r['price'] * (1 - $pct / 100) * ($inCost ? 1 + $rate / 100 : 1);
            $out[] = ['line_total' => $r['line_total'], 'base_qty' => round($r['qty'] * $r['factor'], 3), 'net_unit_cost' => round($unitNet / $r['factor'], 4)];
        }

        return ['subtotal' => $subtotal, 'discount_pct' => round($pct, 6), 'discount_amount' => $discount, 'after_discount' => $after,
            'vat_amount' => $vat, 'total' => round($after + $vat, 2), 'lines' => $out];
    }

    public static function money(float|int|string|null $v): string
    {
        return number_format((float) $v, 2) . ' ج';
    }
}
