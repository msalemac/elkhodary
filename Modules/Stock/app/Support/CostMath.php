<?php

namespace Modules\Stock\Support;

/** 🧮 التكلفة بالتلات طرق (01 §18.4) — دوال صافية (stock:selftest) · الحقيقي بيستخدم نفس المنطق على الدفعات */
final class CostMath
{
    /**
     * @param  list<array{qty_left:float, unit_cost:?float}>  $batches  مترتّبة من الأقدم
     * @return array{avg:?float, fifo:?float, last:?float}  تكلفة الوحدة لبيعة $qty
     */
    public static function three(array $batches, float $qty, ?float $lastPurchase): array
    {
        $known = array_filter($batches, fn ($b) => $b['unit_cost'] !== null && $b['qty_left'] > 0);
        $q = array_sum(array_column($known, 'qty_left'));
        $avg = $q > 0 ? array_sum(array_map(fn ($b) => $b['qty_left'] * $b['unit_cost'], $known)) / $q : $lastPurchase;
        $left = $qty;
        $sum = 0.0;
        $taken = 0.0;
        foreach ($batches as $b) {
            if ($left <= 0) {
                break;
            }
            $t = min($left, $b['qty_left']);
            if ($t <= 0) {
                continue;
            }
            $sum += $t * ($b['unit_cost'] ?? $lastPurchase ?? 0);
            $taken += $t;
            $left -= $t;
        }
        if ($left > 0) {
            $sum += $left * ($lastPurchase ?? 0);
            $taken += $left;
        }

        return ['avg' => $avg !== null ? round($avg, 4) : null, 'fifo' => $taken > 0 ? round($sum / $taken, 4) : null, 'last' => $lastPurchase];
    }
}
