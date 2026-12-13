<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\DB;

/**
 * 🧪 مجموعة "help" (CLOSE-4): 500 فتحة + 120 تقييم على 30 يوم، موزّعين على الشروحات الموجودة
 *   php artisan demo:seed --only=help   ·   المسح: php artisan demo:clear
 */
final class HelpDemo
{
    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        $keys = array_keys(Help::files());
        if (! $keys) {
            return;
        }
        shuffle($keys);
        $hot = array_slice($keys, 0, 25);   // شوية شروحات بتتفتح أكتر من غيرها
        $ids = [];
        for ($i = 0; $i < 620; $i++) {
            $key = $i % 3 ? $hot[$i % count($hot)] : $keys[$i % count($keys)];
            $kind = $i < 500 ? 'view' : ($i % 4 === 0 ? 'down' : 'up');
            $site = str_starts_with($key, 'attr.') || str_starts_with($key, 'site.') || str_starts_with($key, 'fit.');
            $ids[] = DB::table('help_feedback')->insertGetId([
                'key' => $key, 'audience' => $site && $i % 2 ? 'customer' : 'staff', 'kind' => $kind, 'user_id' => null,
                'visitor' => substr(sha1('demo-h' . $i), 0, 16), 'created_at' => now()->subDays(random_int(0, 29))->subMinutes(random_int(0, 600)),
            ]);
        }
        Demo::rows('help_feedback', $ids);
        $cmd?->line('   500 فتحة · 120 تقييم');
    }
}
