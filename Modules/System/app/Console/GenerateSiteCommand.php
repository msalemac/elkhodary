<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\SiteGenerator;

/**
 * W-1: توليد الموقع من الترمينال (نفس زرار المعالج).
 *   php artisan site:generate                    ← يعرض اللي هيتعمل بس
 *   php artisan site:generate --apply            ← نسخة احتياطية + تنفيذ
 *   php artisan site:generate --apply --rebuild-menus   ← القوايم تتبني من جديد حتى لو فيها روابط
 *   php artisan site:generate --restore=storage/app/generate-backups/generate-….json
 */
class GenerateSiteCommand extends Command
{
    protected $signature = 'site:generate {--apply : نفّذ فعلًا} {--rebuild-menus : ابني القوايم من جديد} {--no-home : من غير رئيسية مسودة} {--restore= : رجّع نسخة احتياطية}';

    protected $description = 'توليد هيكل الموقع: القوايم والصفحات الأساسية والرئيسية (مسودة) من المديولات الشغالة';

    public function handle(): int
    {
        if ($file = $this->option('restore')) {
            try {
                $kept = SiteGenerator::restore(base_path($file));
            } catch (\InvalidArgumentException $e) {
                $this->error($e->getMessage());
                $this->line('النسخ الموجودة: ls -1 ' . SiteGenerator::BACKUP_DIR);

                return self::FAILURE;
            }
            $this->info('✔ رجعت القوايم وظهور الأقسام، واتمسح اللي اتعمل جديد.');
            foreach ($kept as $k) {
                $this->warn("  ما اتمسحش: {$k}");
            }

            return self::SUCCESS;
        }

        $opt = ['rebuild_menus' => (bool) $this->option('rebuild-menus'), 'home' => ! $this->option('no-home')];
        $apply = (bool) $this->option('apply');
        $this->info($apply ? '▶ توليد الموقع' : '👀 عرض بس (مفيش كتابة) — ضيف --apply للتنفيذ');
        foreach (SiteGenerator::plan($opt) as [$kind, $text]) {
            $this->line(($kind === 'do' ? '  ✚ ' : '  · ') . $text);
        }
        if (! $apply) {
            return self::SUCCESS;
        }
        $r = SiteGenerator::run($opt);
        $this->info("✔ خلص. نسخة احتياطية: {$r['backup']}");
        if ($r['layout']) {
            $this->line("الرئيسية الجديدة: \"{$r['layout']->name}\" (مسودة #{$r['layout']->id}) ← اللوحة ← الرئيسية ← معاينة ← نشر");
        }
        $this->line("للرجوع: php artisan site:generate --restore={$r['backup']}");

        return self::SUCCESS;
    }
}
