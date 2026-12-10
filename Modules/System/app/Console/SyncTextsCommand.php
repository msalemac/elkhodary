<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Modules\System\Models\Text;

/**
 * بيلف على الكود ويسجّل كل استدعاء لـ t() (مفتاح + افتراضي) في جدول النصوص:
 *  - مفتاح جديد ← بيتضاف بالافتراضي.
 *  - مفتاح موجود ← الافتراضي بيتحدّث (التعديل من اللوحة ما بيتلمسش أبدًا).
 *  - مفتاح مش موجود في الكود تاني ← بيتعلّم "مش مستخدم" (ومع --prune بيتمسح لو مالوش تعديل).
 *
 *   php artisan texts:sync
 *   php artisan texts:sync --prune
 */
class SyncTextsCommand extends Command
{
    protected $signature = 'texts:sync {--prune : امسح المفاتيح اللي مش مستخدمة ومالهاش تعديل} {--dry : اعرض من غير ما تحفظ}';

    protected $description = 'تسجيل نصوص t() من الكود في جدول النصوص';

    /** t( + مفتاح + , + افتراضي — بعلامة ' أو " مع دعم \' جوه النص */
    private const PATTERN = '/\bt\(\s*([\'"])([a-z0-9_.\-]+)\1\s*(?:,\s*([\'"])((?:\\\\.|(?!\3).)*)\3)?/su';

    public function handle(): int
    {
        $found = $this->scan();
        $this->info('لقيت ' . count($found) . ' مفتاح في الكود.');

        if ($this->option('dry')) {
            foreach ($found as $key => $default) {
                $this->line("  {$key} = " . mb_strimwidth((string) $default, 0, 60, '…'));
            }

            return self::SUCCESS;
        }

        $added = $updated = 0;
        foreach ($found as $key => $default) {
            $text = Text::firstOrNew(['key' => $key]);
            if (! $text->exists) {
                $added++;
            } elseif ($text->default !== $default || ! $text->in_code) {
                $updated++;
            }
            $text->default = $default;
            $text->in_code = true;
            $text->save();
        }

        $unused = Text::whereNotIn('key', array_keys($found))->get();
        foreach ($unused as $text) {
            if ($this->option('prune') && blank($text->value)) {
                $text->delete();
            } elseif ($text->in_code) {
                $text->update(['in_code' => false]);
            }
        }

        $this->info("✔ جديد: {$added} · اتحدّث: {$updated} · مش مستخدم: {$unused->count()}"
            . ($this->option('prune') ? ' (اتمسح اللي مالوش تعديل)' : ''));

        return self::SUCCESS;
    }

    /** @return array<string, string|null> */
    private function scan(): array
    {
        $dirs = array_filter([app_path(), base_path('Modules'), resource_path('views'), base_path('routes')], 'is_dir');
        $found = [];

        foreach ($dirs as $dir) {
            foreach (File::allFiles($dir) as $file) {
                if (! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }
                $code = $file->getContents();
                if (! str_contains($code, 't(')) {
                    continue;
                }
                if (preg_match_all(self::PATTERN, $code, $m, PREG_SET_ORDER)) {
                    foreach ($m as $match) {
                        $key = $match[2];
                        $default = isset($match[4]) ? stripcslashes($match[4]) : null;
                        // أول افتراضي غير فاضي هو اللي بيتسجّل
                        if (! isset($found[$key]) || ($found[$key] === null && $default !== null)) {
                            $found[$key] = $default;
                        }
                    }
                }
            }
        }

        ksort($found);

        return $found;
    }
}
