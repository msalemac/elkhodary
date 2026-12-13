<?php

namespace Modules\Stock\Console;

use Illuminate\Console\Command;
use Modules\Stock\Support\StockLedger;

/**
 * 🔁 stock:rebuild (P-3): الرصيد والمحجوز والتكلفة من الدفتر
 *   --dry-run   ← اعرض الفروق بس
 *   --opening   ← النسخ اللي عندها رصيد من قبل الموديول ← "رصيد افتتاحي" (مرة واحدة)
 */
class StockRebuildCommand extends Command
{
    protected $signature = 'stock:rebuild {--dry-run : اعرض الفروق من غير تصليح} {--opening : اعمل رصيد افتتاحي للأرصدة القديمة}';

    protected $description = 'إعادة حساب الرصيد والتكلفة من دفتر الحركات';

    public function handle(): int
    {
        if ($this->option('opening')) {
            $n = StockLedger::opening((bool) $this->option('dry-run'));
            $this->line(($this->option('dry-run') ? 'هيتعمل' : '✔ اتعمل') . " رصيد افتتاحي لـ {$n} نسخة");
        }
        $diffs = StockLedger::rebuild((bool) $this->option('dry-run'));
        if (! $diffs) {
            $this->info('✔ صفر فروق — الرصيد مطابق للدفتر والدفعات');

            return self::SUCCESS;
        }
        $this->warn(count($diffs) . ' نسخة فيها فرق' . ($this->option('dry-run') ? ' (ما اتصلّحتش — شغّل من غير --dry-run)' : ' (اتصلّحت ✔)') . ':');
        foreach (array_slice($diffs, 0, 30, true) as $id => $d) {
            $this->line("  #{$id}  الكاش {$d['cached']} · الدفتر {$d['ledger']} · الدفعات {$d['batches']}");
        }

        return self::SUCCESS;
    }
}
