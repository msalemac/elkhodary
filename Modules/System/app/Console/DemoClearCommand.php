<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\Demo;

class DemoClearCommand extends Command
{
    protected $signature = 'demo:clear {--yes : من غير سؤال} {--only= : (FIX-78) مجموعة واحدة بس}';

    protected $description = 'مسح البيانات التجريبية بس (أي حاجة حقيقية ما بتتلمسش)';

    public function handle(): int
    {
        if (! Demo::exists()) {
            $this->info('مفيش بيانات تجريبية.');

            return self::SUCCESS;
        }
        $only = $this->option('only') ?: null;
        if (! $this->option('yes') && ! $this->confirm($only ? "هيتمسح تجريبي المجموعة {$only} بس. تكمّل؟" : 'هيتمسح كل التجريبي، وترجع الإعدادات لأصلها. تكمّل؟', true)) {
            return self::FAILURE;
        }

        $result = Demo::clear($only);
        // FIX-50: أرصدة المخزون ترجع مظبوطة (زي زرار اللوحة)
        if (array_key_exists('stock:rebuild', $this->getApplication()->all())) {
            $this->call('stock:rebuild');
        }
        $this->info("✔ اتمسح {$result['deleted']} سجل" . ($result['missing'] ? " ({$result['missing']} كانوا متمسحين قبل كده)" : ''));
        if ($result['kept']) {
            $this->warn("⚠ {$result['kept']} سجل تجريبي فضل — فيه بيانات حقيقية بتشاور عليه (مثلًا فاتورة فيها صنف حقيقي وتجريبي). شوفه من النظام ← البيانات التجريبية.");
        }

        return self::SUCCESS;
    }
}
