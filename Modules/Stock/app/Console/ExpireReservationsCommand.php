<?php

namespace Modules\Stock\Console;

use Illuminate\Console\Command;
use Modules\Stock\Support\SalesService;

/** ⏱ stock:expire-reservations (P-5) — الجدولة بتشغّله كل 10 دقايق */
class ExpireReservationsCommand extends Command
{
    protected $signature = 'stock:expire-reservations';

    protected $description = 'فك الحجوزات اللي مدتها خلصت';

    public function handle(): int
    {
        $n = SalesService::expire();
        $this->line($n ? "✔ اتفك {$n} حجز" : 'مفيش حجوزات خلصت');

        return self::SUCCESS;
    }
}
