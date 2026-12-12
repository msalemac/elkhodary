<?php

namespace Modules\Catalog\Console;

use Illuminate\Console\Command;
use Modules\Catalog\Support\Fitment\Ankusi;
use Throwable;

/**
 * 🔄 تحديث بيانات العربيات من ANKUSI (STEP 23)
 *   php artisan fitment:import-ankusi --dry-run     ← الملخص بس (ما بيغيّرش حاجة)
 *   php artisan fitment:import-ankusi               ← الملخص ← تأكيد ← نسخة ← تحديث
 *   php artisan fitment:import-ankusi --file=~/ankusi.csv   ← من ملف نزّلته بنفسك
 */
class FitmentImportCommand extends Command
{
    protected $signature = 'fitment:import-ankusi {--file= : ملف CSV محلي} {--dry-run : الملخص بس} {--fresh : نزّل الملف من جديد} {--yes : من غير سؤال}';

    protected $description = 'استيراد/تحديث بيانات العربيات من ANKUSI Wheel Fitment Dataset (المقفول 🔒 مش بيتلمس)';

    public function handle(): int
    {
        try {
            $this->line('⬇️  بنزّل/بنقرا الملف…');
            $path = Ankusi::fetch($this->option('file') ? (string) $this->option('file') : null, (bool) $this->option('fresh'));
            $rows = Ankusi::read($path);
            $plan = Ankusi::plan($rows);
        } catch (Throwable $e) {
            $this->error('✘ ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->table(['', 'العدد'], [
            ['سطور في الملف', $plan['total']],
            ['➕ هيتضاف', $plan['added']],
            ['✏️ هيتحدث', $plan['updated']],
            ['🔒 مقفول (هيتخطّى)', $plan['locked']],
            ['= زي ما هو', $plan['same']],
            ['ماركات جديدة', $plan['makes_new']],
        ]);

        if ($this->option('dry-run')) {
            $this->info('الملخص بس — ما اتغيّرش حاجة.');

            return self::SUCCESS;
        }
        if (! $plan['added'] && ! $plan['updated']) {
            $this->info('✔ مفيش جديد.');

            return self::SUCCESS;
        }
        if (! $this->option('yes') && ! $this->confirm('ننفّذ التحديث؟ (هتتاخد نسخة من جدول العربيات الأول)', true)) {
            return self::FAILURE;
        }

        $res = Ankusi::apply($rows, $path);
        $this->info("✔ اتضاف {$res['added']} واتحدث {$res['updated']} · النسخة: storage/app/{$res['backup']}");
        $this->line('الرجوع: php artisan fitment:restore');

        return self::SUCCESS;
    }
}
