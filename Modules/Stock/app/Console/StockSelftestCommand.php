<?php

namespace Modules\Stock\Console;

use Illuminate\Console\Command;
use Modules\Stock\Support\CostMath;
use Modules\Stock\Support\InvoiceMath;

/**
 * ✅ stock:selftest — بوابة المرحلة 3 (04): الحسابات من غير قاعدة بيانات
 *  ① فاتورة 8 × 1000 بخصم 7% وضريبة 14% (مش في التكلفة) ← 930.00 · (في التكلفة) ← 1060.20 · الخصم كمبلغ 560 ← نفس النتيجة
 *  ② (P-5) دفعتين 4 × 900 و4 × 1000 ثم بيع 6 ← المتوسط 950 · FIFO 933.33 · آخر سعر 1000
 */
class StockSelftestCommand extends Command
{
    protected $signature = 'stock:selftest';

    protected $description = 'اختبار حسابات التكلفة (بوابة المرحلة 3)';

    public function handle(): int
    {
        $ok = true;
        $check = function (string $label, float $got, float $want) use (&$ok) {
            $pass = abs($got - $want) < 0.005;
            $ok = $ok && $pass;
            $this->line(($pass ? '✔' : '✘') . " {$label}: " . number_format($got, 2) . ($pass ? '' : ' (المفروض ' . number_format($want, 2) . ')'));
        };
        $line = [['qty' => 8, 'unit_price' => 1000, 'factor' => 1]];
        $check('تكلفة الفردة — خصم 7% وضريبة مش في التكلفة', InvoiceMath::compute(['discount_type' => 'pct', 'discount_value' => 7, 'vat_applied' => true, 'vat_rate' => 14, 'vat_in_cost' => false], $line)['lines'][0]['net_unit_cost'], 930);
        $check('تكلفة الفردة — الضريبة في التكلفة', InvoiceMath::compute(['discount_type' => 'pct', 'discount_value' => 7, 'vat_applied' => true, 'vat_rate' => 14, 'vat_in_cost' => true], $line)['lines'][0]['net_unit_cost'], 1060.20);
        $check('الخصم كمبلغ 560 ← نفس التكلفة', InvoiceMath::compute(['discount_type' => 'amount', 'discount_value' => 560], $line)['lines'][0]['net_unit_cost'], 930);
        $check('المطلوب دفعه', InvoiceMath::compute(['discount_type' => 'pct', 'discount_value' => 7, 'vat_applied' => true, 'vat_rate' => 14], $line)['total'], 8481.60);
        $check('علبة ×4 بـ 400 ← تكلفة القطعة', InvoiceMath::compute([], [['qty' => 2, 'unit_price' => 400, 'factor' => 4]])['lines'][0]['net_unit_cost'], 100);
        $three = CostMath::three([['qty_left' => 4, 'unit_cost' => 900.0], ['qty_left' => 4, 'unit_cost' => 1000.0]], 6, 1000.0);
        $check('بيع 6 بعد دفعتين — المتوسط', (float) $three['avg'], 950);
        $check('بيع 6 بعد دفعتين — FIFO', (float) $three['fifo'], 933.3333);
        $check('بيع 6 بعد دفعتين — آخر سعر', (float) $three['last'], 1000);

        $ok ? $this->info('✔ كل الحسابات صح') : $this->error('✘ فيه حساب غلط — ابعته للمطوّر');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
