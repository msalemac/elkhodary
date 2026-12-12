<?php

namespace Modules\Catalog\Console;

use Illuminate\Console\Command;
use Modules\Catalog\Support\Fitment\Ankusi;
use Throwable;

/**
 * ↩️ الرجوع لنسخة جدول العربيات اللي اتاخدت قبل آخر تحديث (STEP 23)
 *   php artisan fitment:restore            ← الأحدث
 *   php artisan fitment:restore --list     ← النسخ الموجودة
 */
class FitmentRestoreCommand extends Command
{
    protected $signature = 'fitment:restore {file? : مسار النسخة جوه storage/app} {--list} {--yes}';

    protected $description = 'الرجوع لنسخة سابقة من بيانات العربيات';

    public function handle(): int
    {
        $list = Ankusi::backups();
        if ($this->option('list')) {
            $list ? $this->table(['النسخ (الأحدث فوق)'], array_map(fn ($f) => [$f], $list)) : $this->warn('مفيش نسخ.');

            return self::SUCCESS;
        }
        $file = $this->argument('file') ?: ($list[0] ?? null);
        if (! $file) {
            $this->error('مفيش نسخ.');

            return self::FAILURE;
        }
        if (! $this->option('yes') && ! $this->confirm("نرجع لـ {$file}؟ (كل العربيات والماركات الحالية هتتبدّل بالنسخة)", false)) {
            return self::FAILURE;
        }
        try {
            $r = Ankusi::restore($file);
        } catch (Throwable $e) {
            $this->error('✘ ' . $e->getMessage());

            return self::FAILURE;
        }
        $this->info("✔ رجعنا: {$r['makes']} ماركة · {$r['cars']} عربية");

        return self::SUCCESS;
    }
}
