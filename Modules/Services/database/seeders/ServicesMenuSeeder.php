<?php

namespace Modules\Services\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\MenuItem;

/**
 * روابط الخدمات (S-2) والأسئلة الشائعة (S-4) وجنوط ركّبناها (S-5) في القوائم — آمن أكتر من مرة
 *   php artisan db:seed --class="Modules\Services\Database\Seeders\ServicesMenuSeeder"
 */
class ServicesMenuSeeder extends Seeder
{
    public function run(): void
    {
        if (! class_exists(MenuItem::class)) {
            return;
        }
        $links = [['header', 'الخدمات', 'wrench', '/services'], ['footer', 'خدماتنا', 'wrench', '/services']];
        $links[] = ['footer', 'الأسئلة الشائعة', 'question', '/faq'];   // S-4
        $links[] = ['header', 'شغلنا', 'images', '/our-work'];   // S-5
        foreach ($links as [$menu, $label, $icon, $url]) {
            if (\Illuminate\Support\Facades\Route::has('services.index') === false && $url === '/services') {
                continue;
            }
            MenuItem::firstOrCreate(['menu' => $menu, 'type' => 'url', 'url' => $url], [
                'label' => $label, 'icon' => $icon, 'is_visible' => true, 'new_tab' => false,
                'sort' => (int) MenuItem::where('menu', $menu)->max('sort') + 1,
            ]);
        }
        $this->command?->info('✔ روابط الخدمات في القوائم');
    }
}
