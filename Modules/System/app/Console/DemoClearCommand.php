<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\Demo;

class DemoClearCommand extends Command
{
    protected $signature = 'demo:clear {--yes : من غير سؤال}';

    protected $description = 'مسح البيانات التجريبية بس (أي حاجة حقيقية ما بتتلمسش)';

    public function handle(): int
    {
        if (! Demo::exists()) {
            $this->info('مفيش بيانات تجريبية.');

            return self::SUCCESS;
        }
        if (! $this->option('yes') && ! $this->confirm('هيتمسح كل التجريبي، وترجع الإعدادات لأصلها. تكمّل؟', true)) {
            return self::FAILURE;
        }

        $result = Demo::clear();
        $this->info("✔ اتمسح {$result['deleted']} سجل" . ($result['missing'] ? " ({$result['missing']} كانوا متمسحين قبل كده)" : ''));

        return self::SUCCESS;
    }
}
