<?php

namespace Modules\Services\Console;

use Illuminate\Console\Command;
use Modules\Services\Models\Service;
use Modules\Services\Models\ServiceCategory;
use Modules\Services\Support\ServiceLinks;

/** F-82: روابط الخدمات والأقسام العربي ← إنجليزي (مرة واحدة) — كل رابط قديم بيتحوّل 301 للجديد */
class EnglishLinksCommand extends Command
{
    protected $signature = 'services:english-links {--yes : نفّذ (من غيرها بيعرض بس)}';

    protected $description = 'تحويل روابط الخدمات وأقسامها لإنجليزي مع تحويل 301 من القديم';

    public function handle(): int
    {
        $plan = [];
        foreach ([[Service::class, ServiceLinks::SERVICES, '/services/'], [ServiceCategory::class, ServiceLinks::CATEGORIES, '/services/c/']] as [$class, $map, $prefix]) {
            foreach ($class::query()->orderBy('id')->get() as $m) {
                if (! preg_match('/\p{Arabic}/u', (string) $m->slug)) {
                    continue;   // إنجليزي بالفعل
                }
                $new = $map[$m->slug] ?? ServiceLinks::slug($m->name);
                $base = $new;
                for ($i = 2; $class::query()->where('slug', $new)->whereKeyNot($m->id)->exists(); $i++) {
                    $new = $base . '-' . $i;
                }
                $plan[] = [$m, $prefix . $m->slug, $prefix . $new, isset($map[$m->slug]) ? '' : ' (من الاسم — راجعه)'];
            }
        }
        if (! $plan) {
            $this->info('✔ كل الروابط إنجليزي بالفعل.');

            return self::SUCCESS;
        }
        $this->table(['القديم', 'الجديد'], array_map(fn ($p) => [$p[1], $p[2] . $p[3]], $plan));
        if (! $this->option('yes')) {
            $this->warn('ده عرض بس — للتنفيذ: php artisan services:english-links --yes');

            return self::SUCCESS;
        }
        foreach ($plan as [$m, , $to]) {
            $m->slug = basename($to);
            $m->save();   // ServiceLinks::remember ← تحويل 301 من القديم
        }
        $this->info('✔ اتحوّل ' . count($plan) . ' رابط — والقديم بيتحوّل 301 (المحتوى ← التحويلات).');

        return self::SUCCESS;
    }
}
