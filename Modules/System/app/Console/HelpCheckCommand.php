<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\Help;

/**
 * 🔍 help:check (CLOSE-4): بيلف على الكود ويطلّع أي ⓘ مستخدم ومالوش شرح في Modules/{موديول}/help/ar.php
 *   ->withHelp('key') · <x-store.help key="key" /> · Help::get('key') · Help::has('key')
 * والعكس (--unused): شروحات مكتوبة ومش مستخدمة في أي مكان (ما عدا page.* اللي بتتحسب من اسم الصفحة).
 */
class HelpCheckCommand extends Command
{
    protected $signature = 'help:check {--unused : اعرض كمان الشروحات اللي مش مستخدمة}';

    protected $description = 'أي ⓘ في الكود مالوش شرح (والعكس بـ --unused)';

    public const PATTERNS = [
        '/withHelp\(\s*[\'"]([a-z0-9_.\-]+)[\'"]/i',
        '/x-store\.help\s+key="([a-z0-9_.\-]+)"/i',
        '/Help::(?:get|has)\(\s*[\'"]([a-z0-9_.\-]+)[\'"]/i',
    ];

    public function handle(): int
    {
        [$missing, $unused, $used] = self::scan();
        $this->line('مفاتيح مستخدمة في الكود: ' . count($used) . ' · شروحات مكتوبة: ' . count(Help::files()));
        if ($missing) {
            $this->warn('⚠ مستخدمة ومالهاش شرح (' . count($missing) . '):');
            foreach ($missing as $key => $where) {
                $this->line("  {$key}   ← {$where}");
            }
        } else {
            $this->info('✔ كل ⓘ في الكود ليه شرح');
        }
        if ($this->option('unused') && $unused) {
            $this->line('');
            $this->line('مكتوبة ومش مستخدمة (' . count($unused) . '): ' . implode(' · ', $unused));
        }

        return $missing ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{0: array<string,string>, 1: list<string>, 2: array<string,string>} [ناقص ← أول مكان، مش مستخدم، مستخدم] */
    public static function scan(): array
    {
        $files = array_merge(
            glob(base_path('Modules/*/app/{*,*/*,*/*/*,*/*/*/*,*/*/*/*/*}.php'), GLOB_BRACE) ?: [],
            glob(base_path('Modules/*/resources/views/{*,*/*,*/*/*,*/*/*/*}.blade.php'), GLOB_BRACE) ?: [],
            glob(base_path('resources/views/{*,*/*,*/*/*,*/*/*/*}.blade.php'), GLOB_BRACE) ?: [],
            glob(base_path('app/{*,*/*,*/*/*}.php'), GLOB_BRACE) ?: [],
        );
        $used = [];
        foreach (array_unique($files) as $file) {
            $src = (string) @file_get_contents($file);
            foreach (self::PATTERNS as $re) {
                if (preg_match_all($re, $src, $m)) {
                    foreach ($m[1] as $key) {
                        $used[$key] ??= str_replace(base_path() . '/', '', $file);
                    }
                }
            }
        }
        $have = Help::files();
        $missing = array_diff_key($used, $have);
        ksort($missing);
        $unused = array_values(array_filter(array_keys(array_diff_key($have, $used)), fn ($k) => ! str_starts_with($k, 'page.')));
        sort($unused);

        return [$missing, $unused, $used];
    }
}
