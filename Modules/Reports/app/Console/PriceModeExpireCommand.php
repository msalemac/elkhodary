<?php

namespace Modules\Reports\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** ⏱ price-mode:expire (R-4) — كل دقيقة: يقفل الجلسات اللي مدتها خلصت، ويمسح سجل المحاولات الأقدم من 180 يوم */
class PriceModeExpireCommand extends Command
{
    protected $signature = 'price-mode:expire';

    protected $description = 'قفل جلسات وضع الأسعار المنتهية';

    public function handle(): int
    {
        $n = DB::table('price_mode_sessions')->whereNull('ended_at')->where('expires_at', '<=', now())
            ->update(['ended_at' => DB::raw('expires_at'), 'end_reason' => 'timeout', 'updated_at' => now()]);
        DB::table('price_mode_attempts')->where('created_at', '<', now()->subDays(180))->delete();
        if ($n) {
            $this->line("اتقفل {$n} جلسة");
        }

        return self::SUCCESS;
    }
}
