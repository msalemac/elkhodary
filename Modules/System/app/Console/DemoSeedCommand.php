<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\Demo;

class DemoSeedCommand extends Command
{
    protected $signature = 'demo:seed {--force : حتى لو فيه تجريبي قبل كده أو على الإنتاج}';

    protected $description = 'إضافة بيانات تجريبية لكل الموديولات المفعّلة (بتتمسح بـ demo:clear)';

    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('ده الموقع الأساسي — البيانات التجريبية للتطوير بس (أو استخدم --force).');

            return self::FAILURE;
        }
        if (Demo::exists() && ! $this->option('force')) {
            $this->warn('فيه بيانات تجريبية بالفعل — امسحها الأول بـ demo:clear (أو --force للإضافة فوقها).');

            return self::FAILURE;
        }

        $counts = Demo::seed($this);
        foreach ($counts as $type => $n) {
            $this->line("  {$type}: {$n}");
        }
        $this->info('✔ البيانات التجريبية اتضافت — للمسح: php artisan demo:clear');

        return self::SUCCESS;
    }
}
