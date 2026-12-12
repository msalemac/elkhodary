<?php

namespace Modules\Catalog\Console;

use Illuminate\Console\Command;
use Modules\Catalog\Filament\Resources\Cars\CarResource;
use Modules\Catalog\Settings\FitmentSettings;
use Modules\Catalog\Support\Fitment\Ankusi;
use Modules\Catalog\Support\StaffAlerts;
use Throwable;

/**
 * 🔄 تحديث بيانات العربيات من ANKUSI (STEP 23)
 *   php artisan fitment:import-ankusi --dry-run     ← الملخص بس (ما بيغيّرش حاجة)
 *   php artisan fitment:import-ankusi               ← الملخص ← تأكيد ← نسخة ← تحديث
 *   php artisan fitment:import-ankusi --file=~/ankusi.csv   ← من ملف نزّلته بنفسك
 *   php artisan fitment:import-ankusi --queued      ← (FIX-44) ينفّذ طلب زرار اللوحة — schedule:run بيشغّله لوحده
 */
class FitmentImportCommand extends Command
{
    protected $signature = 'fitment:import-ankusi {--file= : ملف CSV محلي} {--dry-run : الملخص بس} {--fresh : نزّل الملف من جديد} {--yes : من غير سؤال} {--queued : نفّذ الطلب المتسجل من اللوحة}';

    protected $description = 'استيراد/تحديث بيانات العربيات من ANKUSI Wheel Fitment Dataset (المقفول 🔒 مش بيتلمس)';

    public function handle(): int
    {
        if ($this->option('queued')) {
            return $this->fromPanel();
        }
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

    /** طلب زرار اللوحة (FIX-44): بيمسح الطلب الأول (عشان ما يتكررش) ← ينفّذ ← النتيجة في الجرس */
    private function fromPanel(): int
    {
        $s = app(FitmentSettings::class);
        $mode = $s->import_requested;
        if (! $mode) {
            return self::SUCCESS;
        }
        $s->import_requested = null;
        $s->import_requested_at = null;
        $s->save();
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');
        $url = rescue(fn () => CarResource::getUrl('index', panel: 'admin'), url('/'), false);

        try {
            $path = Ankusi::fetch(null, true);
            $rows = Ankusi::read($path);
            $plan = Ankusi::plan($rows);
            $line = "في الملف {$plan['total']} · ➕ هيتضاف {$plan['added']} · ✏️ هيتحدث {$plan['updated']} · 🔒 مقفول {$plan['locked']} · = زي ما هو {$plan['same']} · ماركات جديدة {$plan['makes_new']}";
            if ($mode === 'plan' || (! $plan['added'] && ! $plan['updated'])) {
                StaffAlerts::send('Update:Car', $mode === 'plan' ? 'ملخص تحديث بيانات العربيات 📋' : 'بيانات العربيات محدّثة ✔ — مفيش جديد', $line, $url, 'info');
                $this->info($line);

                return self::SUCCESS;
            }
            $res = Ankusi::apply($rows, $path);
            StaffAlerts::send('Update:Car', 'اتحدثت بيانات العربيات ✓', "اتضاف {$res['added']} · اتحدث {$res['updated']} · مقفول {$res['locked']} — الرجوع: php artisan fitment:restore", $url, 'success');
            $this->info("✔ اتضاف {$res['added']} واتحدث {$res['updated']}");

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            StaffAlerts::send('Update:Car', 'تحديث بيانات العربيات ما نجحش ✘', $e->getMessage(), $url, 'danger');
            $this->error('✘ ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
