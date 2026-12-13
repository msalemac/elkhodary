<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\PreLaunch;

/** 🚀 launch:todo (PRE-1) — نفس صفحة "قبل الإطلاق" في الترمينال */
class PreLaunchCommand extends Command
{
    protected $signature = 'launch:todo';

    protected $description = 'البنود الأربعة اللي لازم تخلص قبل الإطلاق';

    public function handle(): int
    {
        $all = PreLaunch::all();
        foreach ($all as $sec) {
            $this->line('');
            $this->line('━━ ' . $sec['title']);
            foreach ($sec['checks'] as $c) {
                $icon = $c['ok'] === null ? 'ℹ' : ($c['ok'] ? '✔' : (! empty($c['soft']) ? '~' : '✘'));
                $this->line("  {$icon} {$c['label']}");
                foreach (array_slice($c['items'] ?? [], 0, 15) as [$label]) {
                    $this->line("      · {$label}");
                }
            }
        }
        $p = PreLaunch::progress($all);
        $this->line('');
        $this->info("الإجباري: {$p['done']} من {$p['total']}");

        return self::SUCCESS;
    }
}
