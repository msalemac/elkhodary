<?php

namespace Modules\Stock\Console;

use Illuminate\Console\Command;
use Modules\Stock\Filament\Resources\StockBalances\StockBalanceResource;

/** 🔔 stock:low-alert (P-6) — كل يوم 10 الصبح: إشعار بعدد الأصناف اللي وصلت حد القلة */
class LowStockAlertCommand extends Command
{
    protected $signature = 'stock:low-alert';

    protected $description = 'إشعار قلة المخزون';

    public function handle(): int
    {
        $n = StockBalanceResource::lowCount();
        if ($n) {
            \Modules\Catalog\Support\StaffAlerts::send('ViewAny:ItemVariant', "⚠ قلة مخزون: {$n} صنف", 'المتاح وصل حد القلة أو أقل — راجع وابعت للتاجر.',
                StockBalanceResource::getUrl('index', ['tableFilters' => ['low' => ['isActive' => true]]], panel: 'admin'), 'warning');
        }
        $this->line($n ? "اتبعت إشعار ({$n})" : 'مفيش قلة مخزون');

        return self::SUCCESS;
    }
}
