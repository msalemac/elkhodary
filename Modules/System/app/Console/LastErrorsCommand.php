<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;

/** FIX-134: آخر أخطاء الموقع من اللوج (الوقت + الرسالة بس، من غير الـ stack) — زرار في الصيانة بدل grep في الترمينال */
class LastErrorsCommand extends Command
{
    protected $signature = 'log:errors {--n=5 : كام خطأ}';

    protected $description = 'آخر أخطاء الموقع من storage/logs';

    public function handle(): int
    {
        $files = glob(storage_path('logs/laravel*.log')) ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        $found = [];
        foreach (array_slice($files, 0, 3) as $f) {
            $found = array_merge($found, self::errors($f));
            if (count($found) >= (int) $this->option('n')) {
                break;
            }
        }
        $found = array_slice($found, 0, max(1, (int) $this->option('n')));
        if (! $found) {
            $this->info('✓ مفيش أخطاء متسجلة في اللوج.');

            return self::SUCCESS;
        }
        foreach ($found as $line) {
            $this->line($line);
        }

        return self::SUCCESS;
    }

    /** أحدث الأخطاء الأول — من آخر ~1MB في الملف */
    public static function errors(string $file): array
    {
        $size = (int) @filesize($file);
        $h = @fopen($file, 'r');
        if (! $h) {
            return [];
        }
        fseek($h, max(0, $size - 1048576));
        $text = (string) stream_get_contents($h);
        fclose($h);
        preg_match_all('/^\[([\d\-: ]+)\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.+?)(?= \{"| \[\]|$)/m', $text, $m, PREG_SET_ORDER);

        return array_reverse(array_map(fn ($x) => '[' . $x[1] . '] ' . mb_substr(trim($x[3]), 0, 500), $m));
    }
}
