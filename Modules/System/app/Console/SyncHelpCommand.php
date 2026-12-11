<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Models\HelpEntry;
use Modules\System\Support\Help;

/**
 * بيسجّل الشروحات من ملفات Modules/{Name}/help/ar.php في الجدول:
 *  - شرح جديد ← بيتضاف.
 *  - شرح موجود ومحدش عدّله ← بياخد النسخة الجديدة من الكود.
 *  - شرح اتعدّل من اللوحة ← ما بيتلمسش (بس "الأصل" بيتحدّث، عشان زرار "رجوع للأصل").
 */
class SyncHelpCommand extends Command
{
    protected $signature = 'help:sync';

    protected $description = 'تسجيل الشروحات ⓘ من ملفات الموديولات';

    public function handle(): int
    {
        $files = Help::files();
        $added = $updated = $kept = 0;

        foreach ($files as $key => $row) {
            $default = array_intersect_key($row, array_flip(HelpEntry::CONTENT));
            $entry = HelpEntry::firstWhere('key', $key);

            if (! $entry) {
                $entry = new HelpEntry(['key' => $key] + $default);
                $entry->default_snapshot = $default;
                $entry->in_code = true;
                $entry->saveQuietly();
                $added++;

                continue;
            }

            if (! $entry->isModified()) {
                if ($entry->default_snapshot != $default) {
                    $entry->fill($default);
                    $updated++;
                }
            } else {
                $kept++;
            }
            $entry->default_snapshot = $default;
            $entry->in_code = true;
            $entry->saveQuietly();
        }

        HelpEntry::whereNotIn('key', array_keys($files))->update(['in_code' => false]);
        Help::flush();

        $this->info("✔ الشروحات: جديد {$added} · اتحدّث {$updated} · متعدّل من اللوحة (ما اتلمسش) {$kept} · الإجمالي " . count($files));

        return self::SUCCESS;
    }
}
