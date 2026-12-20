<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\SiteTransfer;

/**
 * T-1: تصدير الموقع كله في ملف واحد (القاعدة + الصور والملفات المرفوعة + ملف وصف بالبصمات).
 *   php artisan site:export            ← storage/app/exports/elkhodary-export-….tar.gz
 *   php artisan site:export --db-only  ← القاعدة بس
 * مفيش .env ولا باسورد جوه الملف. الملف بصلاحية 600 — انقله وامسحه بعد الاستيراد.
 */
class ExportSiteCommand extends Command
{
    protected $signature = 'site:export {--db-only : القاعدة بس من غير الملفات}';

    protected $description = 'تصدير الموقع في ملف واحد للنقل (القاعدة + الملفات المرفوعة)';

    public function handle(): int
    {
        $this->info('▶ تصدير الموقع');
        $start = microtime(true);
        try {
            $file = SiteTransfer::export(fn (string $m) => $this->line("  · {$m}"), (bool) $this->option('db-only'));
        } catch (\Throwable $e) {
            $this->error('التصدير ما كملش: ' . $e->getMessage());

            return self::FAILURE;
        }
        $m = json_decode((string) file_get_contents('phar://' . $file . '/manifest.json'), true);
        $rows = array_sum($m['tables']);
        $this->info('✔ خلص في ' . round(microtime(true) - $start, 1) . ' ثانية');
        $this->table(['', ''], [
            ['الملف', str_replace(base_path() . '/', '', $file)],
            ['الحجم', round(filesize($file) / 1048576, 1) . ' MB'],
            ['الجداول / الصفوف', count($m['tables']) . ' / ' . number_format($rows)],
            ['الملفات المرفوعة', $m['files'] . ' (' . round($m['files_bytes'] / 1048576, 1) . ' MB)'],
            ['الدومين', $m['app_url']],
            ['نسخة الكود', $m['commit'] ? substr($m['commit'], 0, 10) : '—'],
        ]);
        $this->line('الخطوة الجاية: انقل الملف للسيرفر الجديد (File Manager أو scp) وشغّل هناك: site:env ثم site:import <الملف>');
        $this->warn('⚠ الملف فيه بيانات العملاء — ما ترفعوش على GitHub، وامسحه من هنا بعد ما النقل يخلص.');

        return self::SUCCESS;
    }
}
