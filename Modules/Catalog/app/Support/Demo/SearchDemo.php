<?php

namespace Modules\Catalog\Support\Demo;

use Illuminate\Support\Facades\DB;
use Modules\System\Support\Demo;

/**
 * 🧪 مجموعة "search" (CLOSE-3): 200 بحث في الموقع (منهم ~30 من غير نتيجة) + 300 بحث "اختار لعربيتك" على 30 يوم
 *   php artisan demo:seed --only=search   ·   المسح: php artisan demo:clear
 */
final class SearchDemo
{
    private const SITE = [
        ['ST-0001', 'code', 1], ['205/55r16', 'size', 1], ['225/45r17', 'size', 1], ['5x114.3', 'pcd', 1], ['r17', 'rim', 1], ['جنط 18', 'rim', 1],
        ['ميشلان', 'name', 4], ['bbs', 'name', 2], ['جنوط', 'name', 9], ['كاوتش استيراد', 'name', 6], ['فلانشة', 'name', 3], ['صواميل', 'name', 2],
        ['hankook', 'name', 3], ['رينج سنتر', 'name', 2], ['جنط سبور', 'name', 0], ['ترصيص', 'name', 0], ['كاوتش 4x4', 'name', 0],
        ['جنط فورد', 'name', 0], ['اطار', 'name', 0], ['continental', 'name', 0], ['حساسات', 'name', 0], ['[كود تاجر]', 'supplier', 1],
    ];

    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        $ids = [];
        for ($i = 0; $i < 200; $i++) {
            // الكلمات الأولى بتتكرر أكتر (توزيع طبيعي)
            [$q, $kind, $res] = self::SITE[min(count(self::SITE) - 1, (int) floor(count(self::SITE) * (random_int(0, 1000) / 1000) ** 1.6))];
            $ids[] = DB::table('search_logs')->insertGetId([
                'q' => $q, 'kind' => $kind, 'results' => $res, 'is_staff' => $i % 15 === 0, 'visitor' => substr(sha1('demo-s' . ($i % 90)), 0, 16),
                'created_at' => now()->subDays(random_int(0, 29))->subMinutes(random_int(0, 720)),
            ]);
        }
        Demo::rows('search_logs', $ids);

        // اختار لعربيتك: عربيات من قايمة "تغطية مصر" لو موجودة، وإلا أي عربيات
        $cars = DB::table('cars')->join('car_makes', 'car_makes.id', '=', 'cars.car_make_id')->where('car_makes.is_popular', true)
            ->inRandomOrder()->limit(40)->pluck('cars.id')->all() ?: DB::table('cars')->inRandomOrder()->limit(40)->pluck('id')->all();
        $sizes = ['205/55R16', '195/65R15', '225/45R17', '215/60R16', '185/65R15', '235/55R18', '265/65R17'];
        $ids = [];
        for ($i = 0; $i < 300; $i++) {
            $mode = $i % 10 < 6 ? 'car' : ($i % 10 < 8 ? 'tire' : ($i % 10 < 9 ? 'rim' : 'check'));
            $car = in_array($mode, ['car', 'check'], true) && $cars ? $cars[(int) floor(count($cars) * (random_int(0, 1000) / 1000) ** 2)] ?? $cars[0] : null;
            $size = $sizes[$i % count($sizes)];
            $ids[] = DB::table('fitment_searches')->insertGetId([
                'mode' => $mode, 'car_id' => $car,
                'query' => $mode === 'tire' ? $size : ($mode === 'rim' ? (16 + $i % 3) . '|5x114.3' : ($mode === 'check' ? 'ST-000' . ($i % 9 + 1) : null)),
                'rim' => $mode === 'rim' ? 16 + $i % 3 : ($mode === 'car' && $i % 4 === 0 ? 17 : null),
                'results' => $i % 4 === 0 ? 0 : random_int(1, 6), 'is_staff' => $i % 20 === 0,
                'visitor' => substr(sha1('demo-f' . ($i % 120)), 0, 16), 'created_at' => now()->subDays(random_int(0, 29))->subMinutes(random_int(0, 720)),
            ]);
        }
        Demo::rows('fitment_searches', $ids);
        $cmd?->line('   200 بحث موقع · 300 بحث اختار لعربيتك');
    }
}
