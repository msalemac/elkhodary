<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\System\Support\Maintenance;
use Modules\System\Support\SiteTransfer;

/**
 * T-2: استيراد ملف site:export على السيرفر الجديد.
 *   php artisan site:import storage/app/exports/elkhodary-export-….tar.gz
 *   php artisan site:import <الملف> --force   ← القاعدة فيها بيانات: نسخة احتياطية منها الأول وبعدين الكتابة فوقها
 * الترتيب: clone + composer install ← site:env ← site:import ← افتح الموقع.
 */
class ImportSiteCommand extends Command
{
    protected $signature = 'site:import {file : مسار ملف التصدير} {--force : اكتب فوق قاعدة فيها بيانات (بعد نسخة احتياطية منها)}';

    protected $description = 'استيراد الموقع من ملف site:export (القاعدة + الملفات + تبديل الدومين)';

    public function handle(): int
    {
        $file = $this->argument('file');
        $file = str_starts_with($file, '/') ? $file : base_path($file);

        $this->info('① الفحص');
        $checks = SiteTransfer::preflight(is_file($file) ? (int) filesize($file) * 4 : 0);
        foreach ($checks as [$st, $text]) {
            $this->line(($st === 'ok' ? '  ✔ ' : '  ✘ ') . $text);
        }
        if (collect($checks)->contains(fn ($c) => $c[0] === 'fail')) {
            $this->error('صلّح اللي عليه ✘ الأول (تفاصيل أكتر: tools/server-check/server-check.php).');

            return self::FAILURE;
        }

        $this->info('② الملف');
        try {
            [$m, $tmp] = SiteTransfer::open($file);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        try {
            return $this->import($m, $tmp);
        } finally {
            File::deleteDirectory($tmp);
        }
    }

    private function import(array $m, string $tmp): int
    {
        $newUrl = rtrim((string) config('app.url'), '/');
        $here = SiteTransfer::commit();
        $this->line('  ✔ سليم — ' . count($m['tables']) . ' جدول · ' . number_format(array_sum($m['tables'])) . ' صف · ' . $m['files'] . ' ملف · اتصدّر ' . $m['created_at']);
        $this->line("  الدومين: {$m['app_url']} ← {$newUrl}");
        if ($m['commit'] && $here && $m['commit'] !== $here) {
            $this->warn('  ⚠ الكود هنا (' . substr($here, 0, 10) . ') مش نفس نسخة الكود اللي اتصدّر منها (' . substr($m['commit'], 0, 10) . ').');
            $this->warn('    الأحسن تعمل checkout لنفس الـ commit أو أحدث منه — بعد الاستيراد هيتعمل migrate للفرق.');
        }
        if (str_contains($newUrl, 'localhost') && ! str_contains($m['app_url'], 'localhost')) {
            $this->warn('  ⚠ APP_URL هنا فيه localhost — شغّل site:env وحط الدومين الجديد قبل الاستيراد.');
        }

        $db = DB::connection()->getDatabaseName();
        $existing = count(SiteTransfer::tables());
        if ($existing && ! $this->option('force')) {
            $this->error("القاعدة \"{$db}\" فيها {$existing} جدول — الاستيراد بيكتب فوقها.");
            $this->line('لو متأكد: ضيف --force (هتتاخد نسخة احتياطية منها الأول). ولو ده موقع شغال، غالبًا انت على السيرفر الغلط.');

            return self::FAILURE;
        }
        if (! $this->confirm("هيتكتب في القاعدة \"{$db}\" والملفات في storage/app — أكمّل؟", ! $existing)) {
            $this->line('اتلغى — ولا حاجة اتغيّرت.');

            return self::SUCCESS;
        }
        if ($existing) {
            $this->line('  · نسخة احتياطية من القاعدة الحالية…');
            $backup = SiteTransfer::export(null, true, 'pre-import');
            $this->line('  ✔ ' . str_replace(base_path() . '/', '', $backup));
        }

        $this->info('③ القاعدة');
        $n = SiteTransfer::loadDatabase("{$tmp}/db.sql.gz");
        $this->line("  ✔ {$n} أمر");

        $this->info('④ الملفات');
        $this->line('  ✔ ' . SiteTransfer::restoreFiles($tmp) . ' ملف');

        $this->info('⑤ الدومين والتظبيط');
        $this->line('  ✔ ' . SiteTransfer::replaceDomain($m['app_url'], $newUrl) . " خانة اتغيّر فيها الدومين ({$m['app_url']} ← {$newUrl})");
        if (! file_exists(public_path('storage'))) {
            rescue(fn () => Artisan::call('storage:link'), null, false);
            $this->line(file_exists(public_path('storage')) ? '  ✔ لينك الصور' : '  ✘ لينك الصور ما اتعملش — من اللوحة: الصيانة ← "إصلاح لينك الصور"');
        }
        Artisan::call('migrate', ['--force' => true]);
        $this->line('  ✔ migrate');
        rescue(fn () => Artisan::call('help:sync'), null, false);
        rescue(fn () => Artisan::call('optimize:clear'), null, false);
        $this->line('  ✔ الكاش اتمسح');

        $this->info('⑥ المراجعة');
        $bad = [];
        foreach ($m['tables'] as $t => $count) {
            if (! in_array($t, SiteTransfer::NO_DATA, true) && rescue(fn () => DB::table($t)->count(), -1, false) < $count) {
                $bad[] = $t;
            }
        }
        if ($bad) {
            $this->error('  ✘ جداول ناقصة صفوف: ' . implode(', ', $bad));

            return self::FAILURE;
        }
        $this->line('  ✔ كل الجداول بنفس العدد أو أكتر');

        $this->newLine();
        $this->info('✔ النقل خلص. فاضل يدويًا:');
        foreach (Maintenance::essentials() as $e) {
            $this->line("  {$e['title']} — {$e['where']}");
            if (! str_contains($e['code'], "\n")) {
                $this->line("      {$e['code']}");
            }
        }
        $this->line('  ⑥ SSL للدومين (cPanel ← SSL/TLS Status) وCloudflare (DNS ← الدومين على IP السيرفر الجديد)');
        $this->line('  ⑦ افتح الموقع واللوحة، وشغّل: ~/bin/php artisan app:launch-check');
        $this->line('  ⑧ امسح ملف التصدير من السيرفرين (فيه بيانات العملاء)');
        $this->line('  الحسابات والباسوردات زي ما هي في السيرفر القديم — لو محتاج تغيّر باسورد: site:admin');

        return self::SUCCESS;
    }
}
