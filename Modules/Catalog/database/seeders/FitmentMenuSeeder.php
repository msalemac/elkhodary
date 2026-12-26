<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\MenuItem;

/**
 * روابط أدوات المقاسات في القوائم (STEP 22) — آمن تشغّله أكتر من مرة، والقوائم بتتعدّل من المظهر ← القوائم.
 *   php artisan db:seed --class="Modules\Catalog\Database\Seeders\FitmentMenuSeeder"
 */
class FitmentMenuSeeder extends Seeder
{
    public function run(): void
    {
        if (! class_exists(MenuItem::class)) {
            return;
        }
        foreach ([['header', 'اختار لعربيتك', 'steering-wheel', '/fitment'], ['header', 'أدوات المقاسات', 'calculator', '/fitment/tools'], ['footer', 'أدوات المقاسات', 'calculator', '/fitment/tools'], ['footer', 'حاسبة المقاسات', 'calculator', '/fitment/calculator'], ['footer', 'اقرا كاوتشك', 'magnifying-glass', '/fitment/read-your-tire']] as [$menu, $label, $icon, $url]) {
            MenuItem::firstOrCreate(['menu' => $menu, 'type' => 'url', 'url' => $url], [
                'label' => $label, 'icon' => $icon, 'is_visible' => true, 'new_tab' => false,
                'sort' => (int) MenuItem::where('menu', $menu)->max('sort') + 1,
            ]);
        }
        $this->command?->info('✔ روابط أدوات المقاسات في الهيدر والفوتر');
    }
}
