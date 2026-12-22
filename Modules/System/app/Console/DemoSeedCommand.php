<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\Demo;

class DemoSeedCommand extends Command
{
    protected $signature = 'demo:seed {--force : حتى لو فيه تجريبي قبل كده أو على الإنتاج} {--only= : مجموعة واحدة (inquiries · search · …) — بتتضاف حتى لو فيه تجريبي} {--list : اعرض المجموعات} {--all : (CLOSE-5) كل حاجة: DemoSeeder لو مفيش تجريبي + أي مجموعة ناقصة}';

    protected $description = 'إضافة بيانات تجريبية لكل الموديولات المفعّلة (بتتمسح بـ demo:clear)';

    public function handle(): int
    {
        if (! Demo::allowed() && ! $this->option('force') && ! $this->option('list')) {
            $this->error('ده الموقع الأساسي — شغّل الإضافة من اللوحة: النظام ← البيانات التجريبية ← "تشغيل الإضافة" (أو استخدم --force).');

            return self::FAILURE;
        }
        if ($this->option('list')) {
            foreach (Demo::groups() as $name => $label) {
                $this->line(str_pad($name, 14) . $label . (Demo::groupSeeded($name) ? '  ✔ متضافة' : ''));
            }

            return self::SUCCESS;
        }
        // CLOSE-5: البيانات التجريبية الموحّدة — demo:seed --all (بيكمّل الناقص بس، ما بيكررش)
        if ($this->option('all')) {
            if (! Demo::exists()) {
                $counts = Demo::seed($this);   // DemoSeeder كل موديول + كل المجموعات
            } else {
                foreach (array_keys(Demo::groups()) as $name) {
                    if (! Demo::groupSeeded($name)) {
                        Demo::seedGroup($name, $this);
                    }
                }
                $counts = Demo::counts();
            }
            foreach ($counts as $type => $n) {
                $this->line("  {$type}: {$n}");
            }
            $this->info('✔ البيانات التجريبية الموحّدة جاهزة — للمسح: php artisan demo:clear');

            return self::SUCCESS;
        }
        if ($only = $this->option('only')) {
            if (Demo::groupSeeded($only) && ! $this->option('force')) {
                $this->warn("المجموعة {$only} متضافة قبل كده — demo:clear الأول (أو --force).");

                return self::FAILURE;
            }
            $n = Demo::seedGroup($only, $this);
            $this->info("✔ {$only}: اتضاف {$n} سجل — للمسح: php artisan demo:clear");

            return self::SUCCESS;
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
